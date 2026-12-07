@extends('admin.layout')

@section('title', 'Обзор')
@section('section', 'Обзор каталога')

@section('toolbar')
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button class="button" type="submit">Выйти</button>
    </form>
@endsection

@section('content')
    <main class="dashboard">
        <h1>Обзор каталога</h1>
        <p class="signed-in">Вы вошли как <strong>{{ auth('admin')->user()->name }}</strong>.</p>

        <table class="stats panel">
            <caption class="panel-title">Статистика каталога</caption>
            <thead>
                <tr>
                    <th scope="col">Раздел</th>
                    <th scope="col">Количество</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($stats as $label => $count)
                    <tr>
                        <th scope="row">{{ $label }}</th>
                        <td>{{ number_format($count, 0, ',', ' ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </main>
@endsection
