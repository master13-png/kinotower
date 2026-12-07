<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewFilmController extends Controller
{
    public function index(?Film $film = null): View
    {
        $reviews = Review::with([
            'film' => fn ($query) => $query->withTrashed(),
            'user' => fn ($query) => $query->withTrashed(),
        ])->when($film, fn ($query) => $query->whereBelongsTo($film))
            ->latest()->orderByDesc('id')->paginate(20);

        return view('admin.reviews.index', compact('reviews', 'film'));
    }

    public function approved(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);

        return back()->with('status', 'Отзыв одобрен.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('status', 'Отзыв удалён.');
    }
}
