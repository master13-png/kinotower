@extends('admin.layout')

@section('title', 'Страны')
@section('section', 'Страны')

@section('content')
    <main class="catalog-form panel">
        <h1 class="panel-title">{{ $country->exists ? 'Изменить страну' : 'Добавить страну' }}</h1>
        <form method="POST" action="{{ $country->exists ? route('admin.countries.update', $country) : route('admin.countries.store') }}">
            @csrf
            @if ($country->exists)
                @method('PUT')
            @endif

            <label for="name">Название</label>
            <input id="name" name="name" value="{{ old('name', $country->name) }}" maxlength="50" required>

            <div class="form-actions">
                <button class="button" type="submit">Сохранить</button>
                <a href="{{ route('admin.countries.index') }}">Отмена</a>
            </div>
        </form>
    </main>
@endsection
