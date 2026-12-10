@props(['title' => '관리'])
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | 관리</title>
    <meta name="theme-color" content="#0d1014">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <script src="{{ asset('js/admin.js') }}" defer></script>
</head>
<body class="admin">
    <a class="skip-link" href="#main">본문으로 건너뛰기</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="logo mono" href="{{ route('admin.projects.index') }}">~/관리</a>
            <nav class="site-nav mono" aria-label="관리 메뉴">
                <a href="{{ route('home') }}">사이트 보기</a>
                @auth
                    <form method="POST" action="{{ route('admin.logout') }}" class="inline-form">
                        @csrf
                        <button type="submit" class="link-button">로그아웃</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main" class="container">
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
