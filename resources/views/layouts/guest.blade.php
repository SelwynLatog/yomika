<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ $appSiteName ?? 'YOMIKA' }}</title>

    @php
        $serverWallpaper = $appWallpaperUrl ?? null;
    @endphp
    @if ($serverWallpaper)
        <link rel="preload" as="image" href="{{ $serverWallpaper }}">
    @endif
    <script>
        (function () {
            var root = document.documentElement;
            var serverWp = @json($serverWallpaper);
            var wp = serverWp ? 'url("' + serverWp + '")' : 'none';
            try {
                var raw = localStorage.getItem('yomika_glass_v2');
                if (raw) {
                    var cfg = JSON.parse(raw);
                    if (cfg.blur) root.style.setProperty('--glass-blur', cfg.blur + 'px');
                    if (cfg.fillAlpha !== undefined) root.style.setProperty('--glass-fill-alpha', cfg.fillAlpha);
                    if (cfg.tintAlpha !== undefined) root.style.setProperty('--glass-tint-alpha', cfg.tintAlpha);
                    if (cfg.textMode === 'dark') root.setAttribute('data-text-mode', 'dark');
                    if (cfg.wallpaperUrl) wp = 'url("' + cfg.wallpaperUrl + '")';
                }
            } catch (e) {}
            if (wp !== 'none') root.classList.add('has-wallpaper');
            root.style.setProperty('--wallpaper', wp);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" media="print" onload="this.media='all'" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap"></noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 relative">
    <div class="wallpaper-stage" aria-hidden="true"></div>
    <div class="wallpaper-layer" aria-hidden="true"></div>
    <div class="wallpaper-scrim" aria-hidden="true"></div>

    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <a href="{{ route('home') }}" class="inline-block font-display text-3xl sm:text-4xl font-bold tracking-wide">
                {{ $appSiteName ?? 'YOMIKA' }}
            </a>
            <p class="text-sm opacity-85 mt-1">Every story, part of your collection.</p>
        </div>

        <div class="glass-strong p-6 sm:p-8">
            @if (session('toast'))
                <div class="glass-card p-3 mb-4 text-xs font-medium">
                    {{ session('toast.message') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="glass-card border-rose-400/50 bg-rose-500/15 p-3 mb-4 text-xs">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</body>
</html>
