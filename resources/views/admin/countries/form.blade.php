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

            @include('admin.partials.input', ['field' => 'name', 'title' => 'Название', 'value' => $country->name, 'required' => true, 'maxlength' => 50])

            <div class="form-actions">
                <button class="button" type="submit">Сохранить</button>
                <a href="{{ route('admin.countries.index') }}">Отмена</a>
            </div>
        </form>
    </main>
@endsection
