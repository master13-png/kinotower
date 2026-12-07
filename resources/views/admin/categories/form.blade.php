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

            @include('admin.partials.input', ['field' => 'name', 'title' => 'Название', 'value' => $category->name, 'required' => true, 'maxlength' => 150])

            <label for="parent_id">Родительский жанр</label>
            <select id="parent_id" name="parent_id">
                <option value="">Без родительского жанра</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }}</option>
                @endforeach
            </select>

            <div class="form-actions">
                <button class="button" type="submit">Сохранить</button>
                <a href="{{ route('admin.categories.index') }}">Отмена</a>
            </div>
        </form>
    </main>
@endsection
