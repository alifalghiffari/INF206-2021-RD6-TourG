<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif TourG</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('tourg/tourg.css') }}">
</head>
<body class="@yield('body-class')">
<a class="skip" href="#konten">Ke konten</a>
<header class="site-shell site-header">
    <a class="wordmark" href="{{ route('home') }}">TourG</a>
    @unless(request()->routeIs('login'))
        <nav class="site-nav" aria-label="Navigasi utama">
            @foreach (['home' => 'Beranda', 'aktivitas' => 'Agenda', 'lapangan' => 'Lapangan', 'pemberitahuan' => 'Ajakan', 'profil' => 'Profil'] as $page => $label)
                @php($active = request()->routeIs($page, $page.'.*') || ($page === 'pemberitahuan' && request()->routeIs('permainan', 'menu', 'ajakan.*')))
                <a href="{{ route($page) }}" @if($active) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    @endunless
    @auth
        <a class="btn btn-primary header-action" href="{{ route('permainan') }}">Buat ajakan</a>
    @else
        @if(request()->routeIs('login'))
            <a class="btn btn-outline-dark" href="{{ route('home') }}">Beranda</a>
        @else
            <a class="btn btn-outline-dark" href="{{ route('login') }}">Masuk</a>
        @endif
    @endauth
</header>
<main class="site-shell page-content" id="konten">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
