<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryFilmController extends Controller
{
    public function index(Film $film): View
    {
        return view('admin.film-categories.index', [
            'film' => $film,
            'categories' => $film->categories()->orderBy('name')->get(),
        ]);
    }

    public function create(Film $film): View
    {
        return view('admin.film-categories.create', [
            'film' => $film,
            'categories' => Category::whereDoesntHave('films', fn ($films) => $films->whereKey($film->id))
                ->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Film $film): RedirectResponse
    {
        $data = $request->validate(['category_id' => ['required', 'integer', 'min:1']]);

        DB::transaction(function () use ($film, $data) {
            $current = Film::lockForUpdate()->findOrFail($film->id);
            $category = Category::lockForUpdate()->find($data['category_id']);

            if ($category === null) {
                throw ValidationException::withMessages(['category_id' => 'Выберите действующий жанр.']);
            }

            $current->categories()->syncWithoutDetaching([$category->id]);
        }, 3);

        return to_route('admin.films.categories.index', $film)->with('status', 'Жанр связан с фильмом.');
    }

    public function destroy(Film $film, Category $category): RedirectResponse
    {
        abort_unless($film->categories()->detach($category->id), 404);

        return to_route('admin.films.categories.index', $film)->with('status', 'Жанр убран из фильма.');
    }
}
