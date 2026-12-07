@extends('admin.layout')

@section('title', 'Жанры')
@section('section', 'Жанры')

@section('content')
    <main>
        <div class="page-heading">
            <h1>Жанры</h1>
            <a class="button" href="{{ route('admin.categories.create') }}">Добавить жанр</a>
        </div>

        <div class="table-scroll">
            <table class="stats">
                <thead><tr><th scope="col">Название</th><th scope="col">Родительский жанр</th><th scope="col">Действия</th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <th scope="row">{{ $category->name }}</th>
                            <td>{{ $category->parent?->name ?? '—' }}</td>
                            <td class="actions">
                                <a href="{{ route('admin.categories.edit', $category) }}">Изменить</a>
                                @include('admin.partials.delete', ['action' => route('admin.categories.destroy', $category), 'label' => 'Удалить'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Жанров пока нет.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $categories])
    </main>
@endsection
