@extends('admin.layout')

@section('title', 'Вход')
@section('section', 'Вход')

@section('content')
    <main class="login-card panel">
        <h1 class="panel-title">Вход в админку</h1>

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

            <button class="button" type="submit">Войти</button>
        </form>
    </main>
@endsection
