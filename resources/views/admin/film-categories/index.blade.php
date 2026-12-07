@extends('admin.layout')

@section('title', 'Жанры фильма')
@section('section', 'Жанры фильма')

@section('content')
    <main>
        <div class="page-heading">
            <h1>Жанры фильма «{{ $film->name }}»</h1>
            <a class="button" href="{{ route('admin.films.categories.create', $film) }}">Добавить жанр к фильму</a>
        </div>
        <p><a href="{{ route('admin.films.show', $film) }}">« К фильму</a></p>
        <div class="table-scroll">
            <table class="stats">
                <thead><tr><th scope="col">Жанр</th><th scope="col">Действия</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <th scope="row">{{ $category->name }}</th>
                            <td class="actions">
                                @include('admin.partials.delete', ['action' => route('admin.films.categories.destroy', [$film, $category]), 'label' => 'Убрать из фильма'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2">У фильма пока нет жанров.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
@endsection
