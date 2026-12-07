<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Rating;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RatingFilmController extends Controller
{
    public function index(?Film $film = null): View
    {
        $ratings = Rating::with([
            'film' => fn ($query) => $query->withTrashed(),
            'user' => fn ($query) => $query->withTrashed(),
        ])->when($film, fn ($query) => $query->whereBelongsTo($film))
            ->latest()->orderByDesc('id')->paginate(20);

        return view('admin.ratings.index', compact('ratings', 'film'));
    }

    public function destroy(Rating $rating): RedirectResponse
    {
        $rating->delete();

        return back()->with('status', 'Оценка удалена.');
    }
}
