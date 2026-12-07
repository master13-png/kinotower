@extends('admin.layout')

@section('title', 'Вход')
@section('body-class', 'login-page')

@section('content')
    <main class="login-card">
        <p class="brand"><span class="brand-icon" aria-hidden="true">▶</span> Kinotower</p>
        <h1>Вход в админку</h1>
        <p class="muted">Введите данные администратора.</p>

        <form method="POST" action="{{ route('admin.login.store') }}">
            @csrf

            <label for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   autocomplete="username" maxlength="255" required
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="error" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <p id="password-error" class="error" role="alert">{{ $message }}</p>
            @enderror

            <button class="button primary" type="submit">Войти</button>
        </form>
    </main>
@endsection
