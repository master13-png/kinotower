@extends('admin.layout')

@section('title', 'Оценки')
@section('section', 'Оценки')

@section('content')
    <main>
        <div class="page-heading">
            <h1>{{ $film ? 'Оценки фильма «'.$film->name.'»' : 'Оценки фильмов' }}</h1>
        </div>

        @if ($film)
            <div class="record-links">
                <a href="{{ route('admin.ratings.index') }}">« Все оценки</a>
                @unless ($film->trashed())
                    <a href="{{ route('admin.films.show', $film) }}">Карточка фильма</a>
                @endunless
            </div>
        @endif

        <div class="table-scroll">
            <table class="stats">
                <thead>
                    <tr>
                        @unless ($film)<th scope="col">Фильм</th>@endunless
                        <th scope="col">Пользователь</th><th scope="col">Балл</th><th scope="col">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ratings as $rating)
                        <tr>
                            @unless ($film)
                                <td><a href="{{ route('admin.films.ratings.index', $rating->film) }}">{{ $rating->film->name }}</a></td>
                            @endunless
                            <td>{{ $rating->user->fio }}</td>
                            <td>{{ $rating->ball }}</td>
                            <td class="actions">
                                @include('admin.partials.delete', ['action' => route('admin.ratings.destroy', $rating), 'label' => 'Удалить'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $film ? 3 : 4 }}">Оценок пока нет.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $ratings])
    </main>
@endsection
