@extends('admin.layout')

@section('title', 'Отзывы')
@section('section', 'Отзывы')

@section('content')
    <main>
        <div class="page-heading">
            <h1>{{ $film ? 'Отзывы к фильму «'.$film->name.'»' : 'Отзывы' }}</h1>
        </div>

        @if ($film)
            <div class="record-links">
                <a href="{{ route('admin.reviews.index') }}">« Все отзывы</a>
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
                        <th scope="col">Автор</th><th scope="col">Отзыв</th><th scope="col">Статус</th><th scope="col">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            @unless ($film)
                                <td><a href="{{ route('admin.films.reviews.index', $review->film) }}">{{ $review->film->name }}</a></td>
                            @endunless
                            <td>{{ $review->user->fio }}</td>
                            <td class="review-message">{{ $review->message }}</td>
                            <td>{{ $review->is_approved ? 'Одобрен' : 'На модерации' }}</td>
                            <td class="actions">
                                @unless ($review->is_approved)
                                    <form class="inline-form" method="POST" action="{{ route('admin.reviews.approved', $review) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button" type="submit">Одобрить</button>
                                    </form>
                                @endunless
                                @include('admin.partials.delete', ['action' => route('admin.reviews.destroy', $review), 'label' => 'Удалить'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $film ? 4 : 5 }}">Отзывов пока нет.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $reviews])
    </main>
@endsection
