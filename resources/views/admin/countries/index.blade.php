@extends('admin.layout')

@section('title', 'Страны')
@section('section', 'Страны')

@section('content')
    <main>
        <div class="page-heading">
            <h1>Страны</h1>
            <a class="button" href="{{ route('admin.countries.create') }}">Добавить страну</a>
        </div>

        <div class="table-scroll">
            <table class="stats">
                <thead><tr><th scope="col">Название</th><th scope="col">Действия</th></tr></thead>
                <tbody>
                    @forelse ($countries as $country)
                        <tr>
                            <th scope="row">{{ $country->name }}</th>
                            <td class="actions">
                                <a href="{{ route('admin.countries.edit', $country) }}">Изменить</a>
                                @include('admin.partials.delete', ['action' => route('admin.countries.destroy', $country), 'label' => 'Удалить'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2">Стран пока нет.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $countries])
    </main>
@endsection
