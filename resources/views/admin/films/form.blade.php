@extends('admin.layout')

@section('title', 'Фильмы')
@section('section', 'Фильмы')

@section('content')
    <main class="catalog-form panel">
        <h1 class="panel-title">{{ $film->exists ? 'Изменить фильм' : 'Добавить фильм' }}</h1>
        @if ($countries->isEmpty())
            <p class="form-hint">Сначала <a href="{{ route('admin.countries.create') }}">добавьте страну</a>.</p>
        @endif
        <form method="POST" action="{{ $film->exists ? route('admin.films.update', $film) : route('admin.films.store') }}">
            @csrf
            @if ($film->exists)
                @method('PUT')
            @endif

            @include('admin.partials.input', ['field' => 'name', 'title' => 'Название', 'value' => $film->name, 'required' => true, 'maxlength' => 150])

            <label for="country_id">Страна</label>
            <select id="country_id" name="country_id" required>
                <option value="">Выберите страну</option>
                @foreach ($countries as $country)
                    <option value="{{ $country->id }}" @selected(old('country_id', $film->country_id) == $country->id)>{{ $country->name }}</option>
                @endforeach
            </select>

            @include('admin.partials.input', ['field' => 'year_of_issue', 'title' => 'Год выпуска', 'value' => $film->year_of_issue, 'required' => true, 'type' => 'number', 'min' => 1901, 'max' => 2155])
            @include('admin.partials.input', ['field' => 'duration', 'title' => 'Длительность (минуты)', 'value' => $film->duration, 'required' => true, 'type' => 'number', 'min' => 1, 'max' => 65535])
            @include('admin.partials.input', ['field' => 'age', 'title' => 'Возрастное ограничение', 'value' => $film->age, 'required' => true, 'type' => 'number', 'min' => 0, 'max' => 255])
            @include('admin.partials.input', ['field' => 'link_img', 'title' => 'Ссылка на постер', 'value' => $film->link_img, 'type' => 'url', 'maxlength' => 255])
            @include('admin.partials.input', ['field' => 'link_kinopoisk', 'title' => 'Ссылка на Кинопоиск', 'value' => $film->link_kinopoisk, 'type' => 'url', 'maxlength' => 255])
            @include('admin.partials.input', ['field' => 'kinopoisk_rating', 'title' => 'Рейтинг Кинопоиска (из 10)', 'value' => $film->kinopoisk_rating, 'type' => 'number', 'min' => 0, 'max' => 10, 'step' => '0.1'])
            @include('admin.partials.input', ['field' => 'link_video', 'title' => 'Ссылка на видео', 'value' => $film->link_video, 'required' => true, 'type' => 'url', 'maxlength' => 255])

            <fieldset class="genre-options">
                <legend>Жанры</legend>
                @if ($categories->isEmpty())
                    <a href="{{ route('admin.categories.create') }}">Добавить жанр в справочник</a>
                @else
                    <input type="hidden" name="genres_present" value="1">
                    @php($checked = (array) old('category_ids', old('genres_present') ? [] : $selectedCategories))
                    @foreach ($categories as $category)
                        <label>
                            <input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, $checked))>
                            {{ $category->name }}
                        </label>
                    @endforeach
                @endif
            </fieldset>

            <div class="form-actions">
                <button class="button" type="submit" @disabled($countries->isEmpty())>Сохранить</button>
                <a href="{{ $film->exists ? route('admin.films.show', $film) : route('admin.films.index') }}">Отмена</a>
            </div>
        </form>
    </main>
@endsection
