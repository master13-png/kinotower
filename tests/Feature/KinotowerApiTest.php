<?php

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

function apiFilm(Country $country, string $name = 'Black Mirror', int $year = 2010): Film
{
    return $country->films()->create([
        'name' => $name,
        'duration' => 90,
        'year_of_issue' => $year,
        'age' => 0,
        'link_video' => 'https://example.test/trailer',
    ]);
}

test('films support paging, combined filters, and sorting by name, year and mean score', function () {
    $country = Country::factory()->create();
    $otherCountry = Country::factory()->create();
    $category = Category::factory()->create();
    $user = User::factory()->create();
    $first = apiFilm($country, 'Black Mirror A', 2020);
    $second = apiFilm($country, 'Black Mirror B', 2000);
    $other = apiFilm($otherCountry, 'Black Mirror C');
    apiFilm($country, 'Other');
    foreach ([$first, $second, $other] as $film) {
        $film->categories()->attach($category);
    }
    $first->ratings()->create(['user_id' => $user->id, 'ball' => 3]);
    $first->ratings()->create(['user_id' => User::factory()->create()->id, 'ball' => 4]);
    $second->ratings()->create(['user_id' => $user->id, 'ball' => 5]);
    $base = "/api/v1/films?country={$country->id}&category={$category->id}&search=black&size=1";

    $this->getJson($base)->assertOk()->assertJsonPath('total', 2)->assertJsonPath('page', 1)
        ->assertJsonPath('size', 1)->assertJsonPath('films.0.id', $first->id)->assertJsonPath('films.0.ratingAvg', 3.5);
    $this->getJson($base.'&page=2')->assertJsonPath('films.0.id', $second->id);
    $this->getJson($base.'&page=3')->assertJsonPath('size', 0)->assertJsonPath('films', []);
    $this->getJson($base.'&sortBy=year')->assertJsonPath('films.0.id', $second->id);
    $this->getJson($base.'&sortBy=rating&sortDir=desc')->assertJsonPath('films.0.id', $second->id);
    $this->getJson('/api/v1/films?size=0&sortBy=bad')->assertUnprocessable()->assertJsonValidationErrors(['size', 'sortBy']);
});

test('film details and public reviews honor soft deletion and moderation', function () {
    $country = Country::factory()->create();
    $film = apiFilm($country);
    $film->created_at = '2023-01-31 21:59:35';
    $film->save();
    $user = User::factory()->create();
    $genre = Category::factory()->create();
    $film->categories()->attach($genre);
    $approved = $film->reviews()->create(['user_id' => $user->id, 'message' => 'Approved', 'is_approved' => true]);
    $film->reviews()->create(['user_id' => $user->id, 'message' => 'Pending', 'is_approved' => false]);
    $removed = $film->reviews()->create(['user_id' => $user->id, 'message' => 'Deleted', 'is_approved' => true]);
    $removed->delete();
    $url = "/api/v1/films/$film->id";

    $this->getJson($url)->assertOk()->assertJsonPath('id', $film->id)
        ->assertJsonPath('created_at', '2023-01-31T21:59:35.000Z')->assertJsonPath('country.id', $country->id)
        ->assertJsonPath('categories.0', ['id' => $genre->id, 'name' => $genre->name])
        ->assertJsonPath('ratingAvg', null)->assertJsonPath('reviewCount', 2);
    $this->getJson($url.'/reviews')->assertOk()->assertJsonCount(1, 'reviews')
        ->assertJsonPath('reviews.0.id', $approved->id)
        ->assertJsonPath('reviews.0.user', ['id' => $user->id, 'fio' => $user->fio]);
    $film->delete();
    $this->get($url)->assertNotFound()->assertExactJson(['message' => 'Film not found']);
    $this->getJson($url.'/reviews')->assertNotFound()->assertExactJson(['message' => 'Film not found']);
});

test('catalog dictionaries report live film counts and parent genres', function () {
    $gender = Gender::factory()->create();
    $country = Country::factory()->create();
    $parent = Category::factory()->create();
    $child = $parent->children()->create(['name' => 'Western']);
    $film = apiFilm($country);
    $film->categories()->attach($child);
    apiFilm($country, 'Deleted')->delete();

    $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('categories.0.parentCategory', null)
        ->assertJsonPath('categories.1.parentCategory.id', $parent->id)->assertJsonPath('categories.1.filmCount', 1);
    $this->getJson('/api/v1/countries')->assertOk()->assertExactJson([
        'countries' => [['id' => $country->id, 'name' => $country->name, 'filmCount' => 1]],
    ]);
    $this->getJson('/api/v1/genders')->assertOk()->assertExactJson(['genders' => [$gender->only(['id', 'name'])]]);
});

test('signup, signin, private profile, signout and account deletion use real bearer tokens', function () {
    $gender = Gender::factory()->create();
    $profile = ['fio' => 'Demo User', 'email' => 'api-tests@example.test', 'birthday' => '2006-04-15', 'gender_id' => $gender->id];
    $password = str_repeat('long!', 26);
    $credentials = ['email' => $profile['email'], 'password' => $password];

    $this->postJson('/api/v1/auth/signup', [])->assertUnprocessable()->assertJsonValidationErrors(array_keys($profile));
    $signup = $this->postJson('/api/v1/auth/signup', $profile + $credentials)->assertCreated()
        ->assertJsonStructure(['status', 'token', 'id', 'fio'])->assertJsonPath('status', 'success');
    $id = $signup->json('id');
    $token = $signup->json('token');
    $this->postJson('/api/v1/auth/signup', $profile + $credentials)->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson('/api/v1/auth/signin', ['password' => $password.'x'] + $credentials)
        ->assertUnauthorized()->assertExactJson(['status' => 'invalid', 'message' => 'Wrong email or password']);
    $otherToken = $this->postJson('/api/v1/auth/signin', $credentials)->assertOk()->assertJsonPath('id', $id)->json('token');

    $this->get("/api/v1/users/$id")->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
    Auth::forgetGuards();
    $this->withToken($token)->getJson("/api/v1/users/$id")->assertOk()->assertJsonPath('birthday', $profile['birthday'])
        ->assertJsonPath('reviewCount', 0)->assertJsonPath('ratingCount', 0)->assertJsonPath('gender.id', $gender->id);
    $this->getJson('/api/v1/users/8123')->assertNotFound()->assertExactJson(['message' => 'User not found']);
    $this->getJson('/api/v1/users/'.User::factory()->create()->id)->assertForbidden();

    $this->putJson('/api/v1/users', ['fio' => 'Updated Profile'] + $profile)->assertOk()->assertExactJson(['status' => 'success']);
    $this->assertDatabaseHas('users', ['id' => $id, 'fio' => 'Updated Profile']);

    $this->postJson('/api/v1/auth/signout')->assertOk()->assertExactJson(['status' => 'success']);
    Auth::forgetGuards();
    $this->getJson("/api/v1/users/$id")->assertUnauthorized();
    Auth::forgetGuards();
    $this->withToken($otherToken)->deleteJson('/api/v1/users')->assertNoContent();
    $this->assertSoftDeleted('users', ['id' => $id]);
    $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_type' => User::class, 'tokenable_id' => $id]);
    Auth::forgetGuards();
    $this->getJson("/api/v1/users/$id")->assertUnauthorized();
});

test('users create, list and delete only their own reviews and scores', function () {
    $film = apiFilm(Country::factory()->create());
    $user = User::factory()->create();
    $other = User::factory()->create();
    $otherReviews = "/api/v1/users/$other->id/reviews";
    $otherRatings = "/api/v1/users/$other->id/ratings";
    $reviews = "/api/v1/users/$user->id/reviews";
    $ratings = "/api/v1/users/$user->id/ratings";
    $data = ['film_id' => $film->id];
    $this->withToken($user->createToken('api-test')->plainTextToken);
    $this->postJson($otherReviews, $data + ['message' => 'Too good'])->assertForbidden();
    $this->postJson($otherRatings, $data + ['ball' => 4])->assertForbidden();
    $this->postJson($reviews, $data + ['message' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('message');

    $reviewId = $this->postJson($reviews, $data + ['message' => 'Very good'])->assertCreated()
        ->assertJsonPath('is_approved', 0)->assertJsonPath('film.id', $film->id)->json('id');
    $this->getJson($reviews)->assertOk()->assertJsonPath('reviews.0.id', $reviewId);
    $this->deleteJson("$reviews/8134")->assertNotFound()->assertExactJson(['message' => 'Review not found']);
    $this->deleteJson("$reviews/$reviewId")->assertNoContent();
    $this->assertSoftDeleted('reviews', ['id' => $reviewId]);

    $this->postJson($ratings, $data + ['ball' => 6])->assertUnprocessable()->assertJsonValidationErrors('ball');
    $ratingId = $this->postJson($ratings, $data + ['ball' => 5])->assertCreated()
        ->assertJsonPath('score', 5)->assertJsonPath('film.id', $film->id)->json('id');
    $this->postJson($ratings, $data + ['ball' => 4])->assertUnauthorized()
        ->assertExactJson(['status' => 'invalid', 'message' => 'Score exist']);
    $this->getJson($ratings)->assertOk()->assertJsonPath('ratings.0.id', $ratingId);
    $this->deleteJson("$ratings/8134")->assertNotFound()->assertExactJson(['message' => 'Rating not found']);
    $this->deleteJson("$ratings/$ratingId")->assertNoContent();
    $this->assertDatabaseMissing('ratings', ['id' => $ratingId]);
});
