<!doctype html>
<html lang="{{ $htmlLang ?? str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <meta name="robots" content="{{ $__env->yieldContent('robots', $robots ?? 'index,follow') }}">
        <meta name="description" content="{{ $__env->yieldContent('description', 'Undangan digital yang personal dan mudah dibagikan.') }}">
        @php($canonicalUrl = $__env->yieldContent('canonical', url()->current()))
        @if ($canonicalUrl !== '')
            <link rel="canonical" href="{{ $canonicalUrl }}">
    @isset($share)
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $share['title'] }}">
        <meta property="og:description" content="{{ $share['description'] }}">
        @if ($share['url'] !== '')
            <meta property="og:url" content="{{ $share['url'] }}">
        @endif
        @if ($share['image'] !== '')
            <meta property="og:image" content="{{ $share['image'] }}">
        @endif
        <meta name="twitter:card" content="{{ $share['image'] !== '' ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $share['title'] }}">
        <meta name="twitter:description" content="{{ $share['description'] }}">
        @if ($share['image'] !== '')
            <meta name="twitter:image" content="{{ $share['image'] }}">
        @endif
    @endisset
        @endif
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <title>{{ $__env->yieldContent('title', config('app.name', 'Go Undangan')) }}</title>
        @vite(['resources/css/public.css', 'resources/js/public.ts'])
        @stack('head')
    </head>
    <body class="gu-public @yield('body-class')">
        <a class="skip-link" href="#main-content">Lewati ke konten</a>
        @yield('before-main')
        <main id="main-content" tabindex="-1">
            @yield('content')
        </main>
        @yield('after-main')
        @stack('scripts')
    </body>
</html>
