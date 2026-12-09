<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ApiProfileRequest;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController
{
    public function show(Request $request, string $user): JsonResponse
    {
        $profile = $this->ownProfile($request, $user)->load('gender:id,name')->loadCount('reviews', 'ratings');

        return response()->json([
            'id' => $profile->id,
            'fio' => $profile->fio,
            'email' => $profile->email,
            'birthday' => $profile->birthday?->toDateString(),
            'gender' => $profile->gender,
            'reviewCount' => $profile->reviews_count,
            'ratingCount' => $profile->ratings_count,
        ]);
    }

    public function update(ApiProfileRequest $request): JsonResponse
    {
        try {
            $request->user()->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'The email has already been taken.']);
        }

        return response()->json(['status' => 'success']);
    }

    public function destroy(Request $request): Response
    {
        DB::transaction(function () use ($request) {
            $profile = User::lockForUpdate()->findOrFail($request->user()->id);
            $profile->tokens()->delete();
            $profile->delete();
        });

        return response()->noContent();
    }

    public function reviews(Request $request, string $user): JsonResponse
    {
        $reviews = $this->ownProfile($request, $user)->reviews()
            ->with(['film' => fn ($film) => $film->withTrashed()->select('id', 'name')])->orderBy('id')->get();

        return response()->json(['reviews' => $reviews->map($this->reviewData(...))]);
    }

    public function storeReview(Request $request, string $user): JsonResponse
    {
        $profile = $this->ownProfile($request, $user);
        $data = $request->validate([
            'film_id' => ['required', 'integer', Rule::exists('films', 'id')->whereNull('deleted_at')],
            'message' => ['required', 'string', 'min:4', 'max:1024'],
        ]);

        $review = $profile->reviews()->create($data + ['is_approved' => false]);

        return response()->json($this->reviewData($review->load('film:id,name')), 201);
    }

    public function destroyReview(Request $request, string $user, string $id): Response
    {
        $profile = $this->ownProfile($request, $user);
        $review = ctype_digit($id) ? $profile->reviews()->find($id) : null;

        if (! $review) {
            throw new HttpResponseException(response()->json(['message' => 'Review not found'], 404));
        }

        $review->delete();

        return response()->noContent();
    }

    public function ratings(Request $request, string $user): JsonResponse
    {
        $ratings = $this->ownProfile($request, $user)->ratings()
            ->with(['film' => fn ($film) => $film->withTrashed()->select('id', 'name')])->orderBy('id')->get();

        return response()->json(['ratings' => $ratings->map($this->ratingData(...))]);
    }

    public function storeRating(Request $request, string $user): JsonResponse
    {
        $profile = $this->ownProfile($request, $user);
        $data = $request->validate([
            'film_id' => ['required', 'integer', Rule::exists('films', 'id')->whereNull('deleted_at')],
            'ball' => ['required', 'integer', 'between:1,5'],
        ]);

        $rating = DB::transaction(function () use ($profile, $data) {
            $locked = User::lockForUpdate()->findOrFail($profile->id);

            if ($locked->ratings()->where('film_id', $data['film_id'])->exists()) {
                return null;
            }

            return $locked->ratings()->create($data);
        }, 3);

        if ($rating === null) {
            return response()->json(['status' => 'invalid', 'message' => 'Score exist'], 401);
        }

        return response()->json($this->ratingData($rating->load('film:id,name')), 201);
    }

    public function destroyRating(Request $request, string $user, string $id): Response
    {
        $profile = $this->ownProfile($request, $user);
        $rating = ctype_digit($id) ? $profile->ratings()->find($id) : null;

        if (! $rating) {
            throw new HttpResponseException(response()->json(['message' => 'Rating not found'], 404));
        }

        $rating->delete();

        return response()->noContent();
    }

    private function ownProfile(Request $request, string $id): User
    {
        $user = ctype_digit($id) ? User::find($id) : null;

        if (! $user) {
            throw new HttpResponseException(response()->json(['message' => 'User not found'], 404));
        }

        if (! $user->is($request->user())) {
            throw new HttpResponseException(response()->json(['message' => 'Forbidden'], 403));
        }

        return $user;
    }

    private function reviewData(Review $review): array
    {
        return [
            'id' => $review->id,
            'film' => $review->film,
            'message' => $review->message,
            'is_approved' => (int) $review->is_approved,
            'created_at' => $review->created_at?->toIso8601ZuluString('millisecond'),
        ];
    }

    private function ratingData(Rating $rating): array
    {
        return [
            'id' => $rating->id,
            'film' => $rating->film,
            'score' => (int) $rating->ball,
            'created_at' => $rating->created_at?->toIso8601ZuluString('millisecond'),
        ];
    }
}
