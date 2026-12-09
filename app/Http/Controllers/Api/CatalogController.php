<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:1'],
            'sortBy' => ['sometimes', 'in:name,year,rating'],
            'sortDir' => ['sometimes', 'in:asc,desc'],
            'category' => ['sometimes', 'integer', 'min:0'],
            'country' => ['sometimes', 'integer', 'min:0'],
            'search' => ['nullable', 'string'],
        ]);

        $sortColumn = match ($filters['sortBy'] ?? 'name') {
            'year' => 'year_of_issue',
            'rating' => 'ratings_avg_ball',
            default => 'name',
        };
        $search = $filters['search'] ?? null;

        $films = $this->films()
            ->when($filters['category'] ?? 0, fn ($query, $id) => $query->whereHas('categories', fn ($genres) => $genres->whereKey($id)))
            ->when($filters['country'] ?? 0, fn ($query, $id) => $query->where('country_id', $id))
            ->when($search !== null, fn ($query) => $query->whereRaw(
                "LOWER(name) LIKE LOWER(?) ESCAPE '!'",
                ['%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%'],
            ))
            ->orderBy($sortColumn, $filters['sortDir'] ?? 'asc')->orderBy('id')
            ->paginate((int) ($filters['size'] ?? 10), ['*'], 'page', (int) ($filters['page'] ?? 1));

        return response()->json([
            'page' => $films->currentPage(),
            'size' => $films->count(),
            'total' => $films->total(),
            'films' => $films->getCollection()->map($this->filmData(...)),
        ]);
    }

    public function show(string $film): JsonResponse
    {
        return response()->json($this->filmData($this->findFilm($this->films(), $film)));
    }

    public function categories(): JsonResponse
    {
        $categories = Category::with('parent:id,name')->withCount('films')->orderBy('id')->get();

        return response()->json(['categories' => $categories->map(fn (Category $category) => [
            'id' => $category->id,
            'name' => $category->name,
            'parentCategory' => $category->parent,
            'filmCount' => $category->films_count,
        ])]);
    }

    public function countries(): JsonResponse
    {
        $countries = Country::withCount('films')->orderBy('id')->get();

        return response()->json(['countries' => $countries->map(fn (Country $country) => [
            'id' => $country->id,
            'name' => $country->name,
            'filmCount' => $country->films_count,
        ])]);
    }

    public function genders(): JsonResponse
    {
        return response()->json(['genders' => Gender::orderBy('id')->get(['id', 'name'])]);
    }

    public function reviews(string $film): JsonResponse
    {
        $reviews = $this->findFilm(Film::query(), $film)->reviews()
            ->where('is_approved', true)->whereHas('user')->with('user:id,fio')->orderBy('id')->get();

        return response()->json(['reviews' => $reviews->map(fn (Review $review) => [
            'id' => $review->id,
            'user' => $review->user,
            'message' => $review->message,
            'created_at' => $review->created_at?->toIso8601ZuluString('millisecond'),
        ])]);
    }

    private function films(): Builder
    {
        return Film::with([
            'country:id,name',
            'categories' => fn ($genres) => $genres->select('categories.id', 'categories.name')->orderBy('categories.id'),
        ])->withAvg('ratings', 'ball')->withCount('reviews');
    }

    private function findFilm(Builder $query, string $id): Film
    {
        $film = ctype_digit($id) ? $query->find($id) : null;

        return $film ?? throw new HttpResponseException(response()->json(['message' => 'Film not found'], 404));
    }

    private function filmData(Film $film): array
    {
        return [
            'id' => $film->id,
            'name' => $film->name,
            'duration' => (int) $film->duration,
            'year_of_issue' => (int) $film->year_of_issue,
            'age' => (int) $film->age,
            'link_img' => $film->link_img,
            'link_kinopoisk' => $film->link_kinopoisk,
            'link_video' => $film->link_video,
            'created_at' => $film->created_at?->toIso8601ZuluString('millisecond'),
            'country' => $film->country,
            'categories' => $film->categories->map->only(['id', 'name']),
            'ratingAvg' => $film->ratings_avg_ball === null ? null : (float) $film->ratings_avg_ball,
            'reviewCount' => $film->reviews_count,
        ];
    }
}
