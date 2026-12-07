@extends('admin.layout')

@section('title', 'Обзор')

@section('content')
    <header class="topbar">
        <div class="container topbar-inner">
            <p class="brand"><span class="brand-icon" aria-hidden="true">▶</span> Kinotower</p>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="button" type="submit">Выйти</button>
            </form>
        </div>
    </header>

    <main class="container dashboard">
        <h1>Обзор каталога</h1>
        <p class="muted">Вы вошли как {{ auth('admin')->user()->name }}.</p>

        <dl class="stats" aria-label="Статистика каталога">
            @foreach ($stats as $label => $count)
                <div class="stat">
                    <dt>{{ $label }}</dt>
                    <dd>{{ number_format($count, 0, ',', ' ') }}</dd>
                </div>
            @endforeach
        </dl>
    </main>
@endsection
