<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Kinotower</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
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

        <div class="page">
            @yield('content')
        </div>

        <footer class="footer">Kinotower</footer>
    </div>
</body>
</html>
