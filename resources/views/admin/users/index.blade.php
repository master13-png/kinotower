@extends('admin.layout')

@section('title', 'Пользователи')
@section('section', 'Пользователи')

@section('content')
    <main>
        <div class="page-heading">
            <h1>{{ $deleted ? 'Удалённые пользователи' : 'Пользователи' }}</h1>
        </div>

        <div class="record-links">
            @if ($deleted)
                <a href="{{ route('admin.users.index') }}">« Действующие пользователи</a>
            @else
                <a href="{{ route('admin.users.index', ['deleted' => 1]) }}">Посмотреть удалённых</a>
            @endif
        </div>

        <div class="table-scroll">
            <table class="stats">
                <thead><tr><th scope="col">ФИО</th><th scope="col">Email</th><th scope="col">Пол</th><th scope="col">Дата рождения</th><th scope="col">Действия</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <th scope="row">{{ $user->fio }}</th>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->gender->name }}</td>
                            <td>{{ $user->birthday?->format('d.m.Y') ?? '—' }}</td>
                            <td class="actions">
                                @if ($deleted)
                                    <form class="inline-form" method="POST" action="{{ route('admin.users.restore', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="button" type="submit">Восстановить</button>
                                    </form>
                                @else
                                    @include('admin.partials.delete', ['action' => route('admin.users.destroy', $user), 'label' => 'Удалить'])
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Пользователи не найдены.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $users])
    </main>
@endsection
