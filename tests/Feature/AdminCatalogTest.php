<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\User;

function catalogFilmData(Country $country, string $name): array
{
    return [
        'name' => $name,
        'country_id' => $country->id,
        'year_of_issue' => 2020,
        'age' => 12,
        'duration' => 90,
        'link_video' => 'https://example.test/video',
    ];
}

test('catalog management is available only to administrators', function () {
    $country = Country::factory()->create();
    $film = Film::create(catalogFilmData($country, 'Private catalog'));

    foreach (['countries', 'categories', 'films', 'users', 'reviews', 'ratings'] as $resource) {
        $this->get(route("admin.$resource.index"))->assertRedirect(route('admin.login'));
    }

    $this->actingAs(User::factory()->create(), 'web')
        ->delete(route('admin.films.destroy', $film))
        ->assertRedirect(route('admin.login'));

    $this->assertNotSoftDeleted($film);
});

test('an administrator manages countries and cannot delete a referenced country', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->get(route('admin.countries.create'))->assertOk()->assertSee('name="name"', false);
    $this->post(route('admin.countries.store'), ['name' => 'Новая страна'])
        ->assertRedirect(route('admin.countries.index'));
    $country = Country::where('name', 'Новая страна')->firstOrFail();
    $this->get(route('admin.countries.index'))->assertSee($country->name);
    $this->get(route('admin.countries.edit', $country))->assertOk();
    $this->put(route('admin.countries.update', $country), ['name' => 'Другая страна'])
        ->assertRedirect(route('admin.countries.index'));
    $this->assertDatabaseHas('countries', ['id' => $country->id, 'name' => 'Другая страна']);

    $film = Film::create(catalogFilmData($country, 'Связанный фильм'));
    $film->delete();
    $this->from(route('admin.countries.index'))->delete(route('admin.countries.destroy', $country))
        ->assertSessionHasErrors('country');
    $this->assertModelExists($country);

    $unused = Country::factory()->create();
    $this->delete(route('admin.countries.destroy', $unused))->assertRedirect(route('admin.countries.index'));
    $this->assertModelMissing($unused);
});

test('genre editing preserves the hierarchy and prevents cycles', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    $parent = Category::factory()->create();

    $this->get(route('admin.categories.create'))->assertOk()->assertSee('name="name"', false);
    $this->post(route('admin.categories.store'), ['name' => 'Спортивный', 'parent_id' => $parent->id])
        ->assertRedirect(route('admin.categories.index'));

    $child = $parent->children()->firstOrFail();
    $this->get(route('admin.categories.index'))->assertSee('Спортивный');
    $this->get(route('admin.categories.edit', $child))->assertOk();
    $this->put(route('admin.categories.update', $parent), ['name' => $parent->name, 'parent_id' => $child->id])
        ->assertSessionHasErrors('parent_id');
    $this->delete(route('admin.categories.destroy', $parent))->assertSessionHasErrors('category');

    $this->put(route('admin.categories.update', $child), ['name' => 'Документальный спорт', 'parent_id' => ''])
        ->assertRedirect(route('admin.categories.index'));
    $this->assertDatabaseHas('categories', ['id' => $child->id, 'name' => 'Документальный спорт', 'parent_id' => null]);
    $this->delete(route('admin.categories.destroy', $child))->assertRedirect(route('admin.categories.index'));
    $this->assertSoftDeleted($child);
});

test('film CRUD and genre management support both filters across pages', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    $country = Country::factory()->create();
    $otherCountry = Country::factory()->create();
    $genre = Category::factory()->create();
    $otherGenre = Category::factory()->create();

    $this->get(route('admin.films.create'))->assertOk()->assertSee('name="name"', false);
    $this->post(route('admin.films.store'), catalogFilmData($country, 'Z Film target'))->assertRedirect();
    $film = Film::where('name', 'Z Film target')->firstOrFail();
    $this->get(route('admin.films.show', $film))->assertOk()->assertSee($film->name);
    $this->get(route('admin.films.edit', $film))->assertOk();
    $this->put(route('admin.films.update', $film), catalogFilmData($country, 'Z Edited film'))
        ->assertRedirect(route('admin.films.show', $film));
    $this->assertDatabaseHas('films', ['id' => $film->id, 'name' => 'Z Edited film']);
    $this->put(route('admin.films.update', $film), array_replace(catalogFilmData($country, 'Unsafe'), ['link_video' => 'javascript:alert(1)']))
        ->assertSessionHasErrors('link_video');

    $this->get(route('admin.films.categories.create', $film))->assertOk()->assertSee($genre->name);
    $genreList = route('admin.films.categories.index', $film);
    foreach (range(1, 2) as $attempt) {
        $this->post(route('admin.films.categories.store', $film), ['category_id' => $genre->id])
            ->assertRedirect($genreList);
    }
    $this->get($genreList)->assertSee($genre->name);
    expect($film->categories()->count())->toBe(1);
    $this->delete(route('admin.films.categories.destroy', [$film, $otherGenre]))->assertNotFound();

    $wrongGenre = Film::create(catalogFilmData($country, 'Wrong genre'));
    $wrongGenre->categories()->attach($otherGenre);
    $wrongCountry = Film::create(catalogFilmData($otherCountry, 'Wrong country'));
    $wrongCountry->categories()->attach($genre);

    foreach (range(1, 15) as $number) {
        $match = Film::create(catalogFilmData($country, "Film $number"));
        $match->categories()->attach($genre);
    }

    $filters = ['country_id' => $country->id, 'category_id' => $genre->id];
    $this->get(route('admin.films.index', $filters))
        ->assertOk()->assertSee('Далее')
        ->assertSee(route('admin.films.index', $filters + ['page' => 2]))
        ->assertDontSee('Z Edited film')->assertDontSee('Wrong genre')->assertDontSee('Wrong country');
    $this->get(route('admin.films.index', $filters + ['page' => 2]))
        ->assertSee('Z Edited film')->assertDontSee('Wrong genre')->assertDontSee('Wrong country');

    $this->delete(route('admin.films.categories.destroy', [$film, $genre]))->assertRedirect($genreList);
    expect($film->categories()->exists())->toBeFalse();
    $this->assertModelExists($genre);
    $this->delete(route('admin.films.destroy', $film))->assertRedirect(route('admin.films.index'));
    $this->assertSoftDeleted($film);
    $this->get(route('admin.films.show', $film))->assertNotFound();
});

test('a deleted user can be viewed and restored in the admin panel', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    $user = User::factory()->create(['fio' => 'Имя для восстановления']);
    $active = route('admin.users.index');
    $deleted = route('admin.users.index', ['deleted' => 1]);

    $this->get($active)->assertSee($user->fio);
    $this->delete(route('admin.users.destroy', $user))->assertRedirect($active);
    $this->assertSoftDeleted($user);
    $this->get($active)->assertDontSee($user->fio);
    $this->get($deleted)->assertSee($user->fio);
    $this->patch(route('admin.users.restore', $user))->assertRedirect($deleted);
    $this->assertNotSoftDeleted($user);
    $this->get($active)->assertSee($user->fio);
});

test('reviews and ratings can be filtered per film and moderated after user removal', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    $country = Country::factory()->create();
    $film = Film::create(catalogFilmData($country, 'Первый фильм'));
    $other = Film::create(catalogFilmData($country, 'Другой фильм'));
    $user = User::factory()->create();
    $review = $film->reviews()->create(['user_id' => $user->id, 'message' => 'Первый отзыв']);
    $otherReview = $other->reviews()->create(['user_id' => $user->id, 'message' => 'Второй отзыв']);
    $rating = $film->ratings()->create(['user_id' => $user->id, 'ball' => 8]);
    $otherRating = $other->ratings()->create(['user_id' => $user->id, 'ball' => 6]);
    $user->delete();
    $other->delete();

    $this->get(route('admin.reviews.index'))->assertOk()->assertSee($otherReview->message);
    $filmReviews = route('admin.films.reviews.index', $film);
    $this->get($filmReviews)->assertSee($review->message)->assertDontSee($otherReview->message);
    $this->from($filmReviews)->patch(route('admin.reviews.approved', $review))->assertRedirect($filmReviews);
    expect($review->fresh()->is_approved)->toBeTrue();
    $this->delete(route('admin.reviews.destroy', $review))->assertRedirect();
    $this->assertSoftDeleted($review);

    $this->get(route('admin.ratings.index'))->assertOk()->assertSee($other->name);
    $filmRatings = route('admin.films.ratings.index', $film);
    $this->get($filmRatings)->assertOk()
        ->assertSee(route('admin.ratings.destroy', $rating))
        ->assertDontSee(route('admin.ratings.destroy', $otherRating));
    $this->get(route('admin.films.ratings.index', $other))->assertOk();
    $this->from($filmRatings)->delete(route('admin.ratings.destroy', $rating))->assertRedirect($filmRatings);
    $this->assertModelMissing($rating);
    $this->assertModelExists($otherRating);
});

test('film forms save genre selections and render the poster in both views', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    $country = Country::factory()->create();
    $first = Category::factory()->create();
    $second = Category::factory()->create();
    $data = catalogFilmData($country, 'Poster test') + ['link_img' => 'https://example.test/poster.jpg', 'kinopoisk_rating' => '8.4'];

    $this->post(route('admin.films.store'), $data + ['category_ids' => [$first->id, $second->id]])
        ->assertRedirect();
    $film = Film::where('name', $data['name'])->firstOrFail();
    expect($film->categories()->count())->toBe(2);
    expect($film->kinopoisk_rating)->toBe('8.4');
    $this->get(route('admin.films.show', $film))->assertSee('8.4 / 10');

    $this->get(route('admin.films.index'))->assertSee('src="'.$data['link_img'].'"', false);
    $this->get(route('admin.films.show', $film))->assertSee('src="'.$data['link_img'].'"', false);
    $this->get(route('admin.films.edit', $film))->assertSee('value="'.$first->id.'" checked', false);

    $first->delete();
    $this->put(route('admin.films.update', $film), $data + ['category_ids' => [$first->id]])
        ->assertSessionHasErrors('category_ids');
    expect($film->categories()->whereKey($second->id)->exists())->toBeTrue();

    $this->put(route('admin.films.update', $film), $data + ['genres_present' => '1'])
        ->assertRedirect(route('admin.films.show', $film));
    expect($film->categories()->exists())->toBeFalse();
    $this->assertDatabaseHas('category_films', ['film_id' => $film->id, 'category_id' => $first->id]);
});
