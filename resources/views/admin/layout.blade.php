<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Kinotower</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="@yield('body-class')">
    @yield('content')
</body>
</html>
