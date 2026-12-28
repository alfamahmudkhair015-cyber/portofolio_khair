<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · Portofolio Khair</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-slate-950 text-slate-100 antialiased" data-page="@yield('page')">
    @yield('content')
    <script src="{{ asset('js/admin.js') }}" defer></script>
</body>
</html>
