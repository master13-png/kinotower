<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Kinotower</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <script src="{{ asset('js/admin.js') }}" defer></script>
</head>
<body>
    <div class="site">
        <header class="masthead">
            <div class="masthead-inner">
                <span class="film-icon" aria-hidden="true">▶</span>
                <div>
                    <p class="wordmark">Kino<span>tower</span></p>
                    <p class="subtitle">Онлайн-кинотеатр</p>
                </div>
            </div>
        </header>

        <div class="toolbar">
            <div class="breadcrumb">
                <span>Админка</span>
                <span aria-hidden="true">»</span>
                <span>@yield('section')</span>
            </div>
            @yield('toolbar')
        </div>

        @auth('admin')
            <nav class="admin-nav" aria-label="Разделы админки">
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Обзор</a>
                <a href="{{ route('admin.countries.index') }}" @if(request()->routeIs('admin.countries.*')) aria-current="page" @endif>Страны</a>
                <a href="{{ route('admin.categories.index') }}" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif>Жанры</a>
                <a href="{{ route('admin.films.index') }}" @if(request()->routeIs('admin.films.*')) aria-current="page" @endif>Фильмы</a>
                <a href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>Пользователи</a>
                <a href="{{ route('admin.reviews.index') }}" @if(request()->routeIs('admin.reviews.*')) aria-current="page" @endif>Отзывы</a>
                <a href="{{ route('admin.ratings.index') }}" @if(request()->routeIs('admin.ratings.*')) aria-current="page" @endif>Оценки</a>
            </nav>
        @endauth

        <div class="page">
            @if (session('status'))
                <p class="notice" role="status">{{ session('status') }}</p>
            @endif
            @if (auth('admin')->check() && $errors->any())
                <ul class="notice error-notice" role="alert">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
            @yield('content')
        </div>

        <footer class="footer">Kinotower</footer>
    </div>
</body>
</html>
