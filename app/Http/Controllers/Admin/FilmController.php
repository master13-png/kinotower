<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FilmController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'country_id' => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $films = Film::with('country', 'categories')
            ->when($filters['country_id'] ?? null, fn ($query, $id) => $query->where('country_id', $id))
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->whereHas('categories', fn ($categories) => $categories->whereKey($id)))
            ->orderBy('name')->orderBy('id')
            ->paginate(15)
            ->appends($filters);

        return view('admin.films.index', [
            'films' => $films,
            'filters' => $filters,
            'countries' => Country::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Film);
    }

    public function store(Request $request): RedirectResponse
    {
        $film = $this->save($request);

        return to_route('admin.films.show', $film)->with('status', 'Фильм добавлен.');
    }

    public function show(Film $film): View
    {
        return view('admin.films.show', ['film' => $film->load('country', 'categories')]);
    }

    public function edit(Film $film): View
    {
        return $this->form($film);
    }

    public function update(Request $request, Film $film): RedirectResponse
    {
        $this->save($request, $film);

        return to_route('admin.films.show', $film)->with('status', 'Фильм изменён.');
    }

    public function destroy(Film $film): RedirectResponse
    {
        $film->delete();

        return to_route('admin.films.index')->with('status', 'Фильм удалён.');
    }

    private function form(Film $film): View
    {
        return view('admin.films.form', [
            'film' => $film,
            'countries' => Country::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'selectedCategories' => $film->exists ? $film->categories()->pluck('categories.id')->all() : [],
        ]);
    }

    private function save(Request $request, ?Film $film = null): Film
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country_id' => ['required', 'integer', 'min:1'],
            'duration' => ['required', 'integer', 'between:1,65535'],
            'year_of_issue' => ['required', 'integer', 'between:1901,2155'],
            'age' => ['required', 'integer', 'between:0,255'],
            'link_img' => ['nullable', 'url:http,https', 'max:255'],
            'link_kinopoisk' => ['nullable', 'url:http,https', 'max:255'],
            'kinopoisk_rating' => ['nullable', 'numeric', 'between:0,10', 'decimal:0,1'],
            'link_video' => ['required', 'url:http,https', 'max:255'],
            'genres_present' => ['sometimes', 'accepted'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $categoryIds = array_key_exists('category_ids', $data) || isset($data['genres_present'])
            ? ($data['category_ids'] ?? [])
            : null;
        unset($data['category_ids'], $data['genres_present']);

        return DB::transaction(function () use ($film, $data, $categoryIds): Film {
            if (Country::lockForUpdate()->find($data['country_id']) === null) {
                throw ValidationException::withMessages(['country_id' => 'Выбранная страна больше недоступна.']);
            }

            $current = $film ? Film::lockForUpdate()->findOrFail($film->id) : new Film;
            $current->fill($data)->save();

            if ($categoryIds !== null) {
                $available = Category::whereKey(array_map('intval', $categoryIds))
                    ->orderBy('id')->lockForUpdate()->pluck('id')->all();

                if (count($available) !== count($categoryIds)) {
                    throw ValidationException::withMessages(['category_ids' => 'Один из выбранных жанров больше недоступен.']);
                }

                $attached = $current->categories()->pluck('categories.id')->all();
                $current->categories()->detach(array_diff($attached, $available));
                $current->categories()->syncWithoutDetaching($available);
            }

            return $current;
        }, 3);
    }
}
