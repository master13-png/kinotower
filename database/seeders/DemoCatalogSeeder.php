<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $country = Country::firstOrCreate(['name' => 'США']);
            $gender = Gender::firstOrCreate(['name' => 'Не указан']);
            $author = User::withTrashed()->firstOrCreate(
                ['email' => 'demo.reviewer@example.test'],
                ['fio' => 'Демо-зритель', 'gender_id' => $gender->id, 'password' => Str::random(32)],
            );

            $examples = [
                [
                    'id' => 279102, 'name' => 'ВАЛЛ·И', 'year' => 2008, 'duration' => 98, 'score' => 8.4, 'demo_ball' => 9,
                    'genres' => ['Мультфильм', 'Фантастика', 'Приключения'],
                    'video' => 'https://video.disney.com/watch/wall-e-4bd8003e33ca293a6ac45c67',
                    'review' => 'Демо-отзыв: удивительно, сколько эмоций роботы передают почти без слов.',
                    'approved' => true,
                ],
                [
                    'id' => 89514, 'name' => 'Рататуй', 'year' => 2007, 'duration' => 111, 'score' => 8.1, 'demo_ball' => 8,
                    'genres' => ['Мультфильм', 'Комедия'],
                    'video' => 'https://video.disney.com/watch/ratatouille-trailer-548985412be9afbe3c75ea63',
                    'review' => 'Демо-отзыв: кухонная суета смешная, а после финала хочется что-нибудь приготовить.',
                    'approved' => false,
                ],
            ];

            foreach ($examples as $example) {
                $url = 'https://www.kinopoisk.ru/film/'.$example['id'].'/';
                $film = Film::withTrashed()->firstOrCreate(['link_kinopoisk' => $url], [
                    'name' => $example['name'],
                    'year_of_issue' => $example['year'],
                    'duration' => $example['duration'],
                    'age' => 0,
                    'country_id' => $country->id,
                    'link_img' => 'https://st.kp.yandex.net/images/film_iphone/iphone360_'.$example['id'].'.jpg',
                    'link_video' => $example['video'],
                    'kinopoisk_rating' => $example['score'],
                ]);

                if (! $film->trashed() && ! $author->trashed()) {
                    $film->ratings()->firstOrCreate(
                        ['user_id' => $author->id],
                        ['ball' => $example['demo_ball']],
                    );
                }

                if (! $film->wasRecentlyCreated) {
                    continue;
                }

                $genres = collect($example['genres'])->map(
                    fn (string $name) => Category::withTrashed()->firstOrCreate(['name' => $name]),
                )->reject(fn (Category $category) => $category->trashed());
                $film->categories()->attach($genres->pluck('id')->all());
                $film->reviews()->create([
                    'user_id' => $author->id,
                    'message' => $example['review'],
                    'is_approved' => $example['approved'],
                ]);
            }

            foreach (['series/95323' => [8.1, 9], 'film/801924' => [6.5, 7]] as $path => [$score, $ball]) {
                $url = 'https://www.kinopoisk.ru/'.$path.'/';
                $films = Film::where(fn ($query) => $query->where('link_kinopoisk', $url)
                    ->orWhere('link_kinopoisk', 'like', $url.'?%'))->get();

                foreach ($films as $film) {
                    if ($film->kinopoisk_rating === null) {
                        $film->update(['kinopoisk_rating' => $score]);
                    }

                    if (! $author->trashed()) {
                        $film->ratings()->firstOrCreate(['user_id' => $author->id], ['ball' => $ball]);
                    }
                }
            }
        });
    }
}
