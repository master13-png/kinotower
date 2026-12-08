@extends('admin.layout')

@section('title', 'Фильмы')
@section('section', 'Фильмы')

@section('content')
    <main>
        <div class="page-heading">
            <h1>Фильмы</h1>
            <a class="button" href="{{ route('admin.films.create') }}">Добавить фильм</a>
        </div>

        <form class="filters" action="{{ route('admin.films.index') }}" method="GET">
            <div>
                <label for="country_id">Страна</label>
                <select id="country_id" name="country_id">
                    <option value="">Все страны</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" @selected((string) ($filters['country_id'] ?? '') === (string) $country->id)>{{ $country->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="category_id">Жанр</label>
                <select id="category_id" name="category_id">
                    <option value="">Все жанры</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="button" type="submit">Показать</button>
            <a href="{{ route('admin.films.index') }}">Сбросить</a>
        </form>

        <div class="table-scroll">
            <table class="stats">
                <thead><tr><th scope="col" class="poster-cell">Постер</th><th scope="col">Название</th><th scope="col">Год</th><th scope="col">Страна</th><th scope="col">Жанры</th><th scope="col">Кинопоиск</th><th scope="col">Действия</th></tr></thead>
                <tbody>
                    @forelse ($films as $film)
                        <tr>
                            <td class="poster-cell">
                                @include('admin.films.poster', ['eager' => false])
                            </td>
                            <th scope="row"><a href="{{ route('admin.films.show', $film) }}">{{ $film->name }}</a></th>
                            <td>{{ $film->year_of_issue }}</td>
                            <td>{{ $film->country->name }}</td>
                            <td>{{ $film->categories->pluck('name')->join(', ') ?: '—' }}</td>
                            <td>{{ $film->kinopoisk_rating ?? '—' }}</td>
                            <td class="actions">
                                <a href="{{ route('admin.films.edit', $film) }}">Изменить</a>
                                @include('admin.partials.delete', ['action' => route('admin.films.destroy', $film), 'label' => 'Удалить'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Фильмы не найдены.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $films])
    </main>
@endsection
