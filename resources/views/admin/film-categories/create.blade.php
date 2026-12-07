@extends('admin.layout')

@section('title', 'Жанры фильма')
@section('section', 'Жанры фильма')

@section('content')
    <main class="catalog-form panel">
        <h1 class="panel-title">Добавить жанр к фильму «{{ $film->name }}»</h1>

        @if ($categories->isEmpty())
            <p class="form-hint">Доступных жанров нет. <a href="{{ route('admin.films.categories.index', $film) }}">Вернуться к списку</a></p>
        @else
            <form method="POST" action="{{ route('admin.films.categories.store', $film) }}">
                @csrf
                <label for="category_id">Жанр</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Выберите жанр</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <div class="form-actions">
                    <button class="button" type="submit">Добавить</button>
                    <a href="{{ route('admin.films.categories.index', $film) }}">Отмена</a>
                </div>
            </form>
        @endif
    </main>
@endsection
