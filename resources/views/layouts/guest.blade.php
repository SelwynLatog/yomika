<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ $appSiteName ?? 'YOMIKA' }}</title>

    @if ($appWallpaperUrl ?? null)
        <link rel="preload" as="image" href="{{ $appWallpaperUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="auth-layout" @if ($appWallpaperUrl ?? null) style="--auth-wallpaper: url('{{ $appWallpaperUrl }}')" @endif>
        <section class="auth-form-side">
            <a href="{{ route('home') }}" class="auth-wordmark">{{ $appSiteName ?? 'YOMIKA' }}</a>

            <div class="auth-form-wrap">
                @if (session('toast'))
                    <p role="status" class="glass-card auth-note">{{ session('toast.message') }}</p>
                @endif

                @yield('content')
            </div>

            <p class="auth-footer">
                <a href="{{ route('catalog.index') }}">Browse the catalog without an account</a>
            </p>
        </section>

        {{-- Decorative: real covers from the catalog, over the site wallpaper that shows when there are too few. --}}
        <aside class="auth-art" aria-hidden="true">
            @if ($authCovers->isNotEmpty())
                <div class="auth-wall">
                    @foreach ($authCovers->chunk(4) as $column)
                        <div class="auth-wall__column">
                            @foreach ([...$column, ...$column] as $coverUrl)
                                <img src="{{ $coverUrl }}" alt="" class="auth-wall__cover" loading="eager" fetchpriority="low" decoding="async">
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </aside>

        <p class="auth-caption" aria-hidden="true">Every story, part of your collection.</p>
    </main>
</body>
</html>
