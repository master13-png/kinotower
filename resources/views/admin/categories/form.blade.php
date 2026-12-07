@extends('admin.layout')

@section('title', 'Жанры')
@section('section', 'Жанры')

@section('content')
    <main class="catalog-form panel">
        <h1 class="panel-title">{{ $category->exists ? 'Изменить жанр' : 'Добавить жанр' }}</h1>
        <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <label for="name">Название</label>
            <input id="name" name="name" value="{{ old('name', $category->name) }}" maxlength="150" required>

            <label for="parent_id">Родительский жанр</label>
            <select id="parent_id" name="parent_id">
                <option value="">Без родительского жанра</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                @endforeach
            </select>

            <div class="form-actions">
                <button class="button" type="submit">Сохранить</button>
                <a href="{{ route('admin.categories.index') }}">Отмена</a>
            </div>
        </form>
    </main>
@endsection
