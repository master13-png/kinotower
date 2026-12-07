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
        $film = new Film;
        $this->save($request, $film);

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
        ]);
    }

    private function save(Request $request, Film $film): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country_id' => ['required', 'integer', 'min:1'],
            'duration' => ['required', 'integer', 'between:1,65535'],
            'year_of_issue' => ['required', 'integer', 'between:1901,2155'],
            'age' => ['required', 'integer', 'between:0,255'],
            'link_img' => ['nullable', 'url:http,https', 'max:255'],
            'link_kinopoisk' => ['nullable', 'url:http,https', 'max:255'],
            'link_video' => ['required', 'url:http,https', 'max:255'],
        ]);

        DB::transaction(function () use ($film, $data) {
            if (Country::lockForUpdate()->find($data['country_id']) === null) {
                throw ValidationException::withMessages(['country_id' => 'Выбранная страна больше недоступна.']);
            }

            $current = $film->exists ? Film::lockForUpdate()->findOrFail($film->id) : $film;
            $current->fill($data)->save();
        }, 3);
    }
}
