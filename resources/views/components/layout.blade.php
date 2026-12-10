@props(['title' => null, 'description' => null])

@php
    $siteName = $site->text('name', config('app.name'));
    $pageTitle = $title ? "{$title} | {$siteName}" : implode(' · ', array_filter([$siteName, $site->text('title')]));
    $pageDescription = $description ?: $site->text('intro');
    $email = $site->text('email');
    $github = $site->text('github');
    $menu = [
        ['label' => '프로젝트', 'route' => 'projects.index', 'active' => 'projects.*'],
        ['label' => '경력', 'route' => 'career', 'active' => 'career'],
        ['label' => '문의', 'route' => 'contact', 'active' => 'contact*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta name="theme-color" content="#0d1014">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
    <a class="skip-link" href="#main">본문으로 건너뛰기</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="logo mono" href="{{ route('home') }}">~/{{ $siteName }}</a>
            <nav class="site-nav mono" aria-label="주요 메뉴">
                @foreach ($menu as $item)
                    <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main id="main" class="container">
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <span class="mono">© {{ date('Y') }} {{ $siteName }}</span>
            <span class="site-footer__links">
                @if ($email !== '')
                    <a href="mailto:{{ $email }}">{{ $email }}</a>
                @endif
                @if (preg_match('#^https?://#i', $github) === 1)
                    <a href="{{ $github }}" rel="noopener">GitHub</a>
                @endif
            </span>
        </div>
    </footer>
</body>
</html>
