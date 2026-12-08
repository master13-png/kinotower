@extends('admin.layout')

@section('title', 'Фильмы')
@section('section', 'Фильмы')

@section('content')
    <main>
        <div class="page-heading">
            <h1>{{ $film->name }}</h1>
            <div class="actions">
                <a class="button" href="{{ route('admin.films.edit', $film) }}">Изменить</a>
                @include('admin.partials.delete', ['action' => route('admin.films.destroy', $film), 'label' => 'Удалить'])
            </div>
        </div>

        <div class="record-links">
            <a href="{{ route('admin.films.index') }}">« Все фильмы</a>
            <a href="{{ route('admin.films.categories.index', $film) }}">Управлять жанрами</a>
            <a href="{{ route('admin.films.reviews.index', $film) }}">Отзывы</a>
            <a href="{{ route('admin.films.ratings.index', $film) }}">Оценки</a>
        </div>

        <div class="film-details">
            @include('admin.films.poster', ['eager' => true])
            <dl class="record-details">
                <dt>Страна</dt><dd>{{ $film->country->name }}</dd>
                <dt>Год выпуска</dt><dd>{{ $film->year_of_issue }}</dd>
                <dt>Длительность</dt><dd>{{ $film->duration }} мин.</dd>
                <dt>Возрастное ограничение</dt><dd>{{ $film->age }}+</dd>
                <dt>Жанры</dt><dd>{{ $film->categories->pluck('name')->join(', ') ?: '—' }}</dd>
                <dt>Рейтинг Кинопоиска</dt><dd>{{ $film->kinopoisk_rating === null ? '—' : $film->kinopoisk_rating.' / 10' }}</dd>
                @foreach (['Кинопоиск' => $film->link_kinopoisk, 'Видео' => $film->link_video] as $title => $url)
                    <dt>{{ $title }}</dt>
                    <dd>
                        @if ($url && preg_match('~^https?://~i', $url))
                            <a href="{{ $url }}">{{ $url }}</a>
                        @else
                            {{ $url ?: '—' }}
                        @endif
                    </dd>
                @endforeach
            </dl>
        </div>
    </main>
@endsection
