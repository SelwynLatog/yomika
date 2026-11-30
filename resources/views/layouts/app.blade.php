<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $appSiteName ?? 'YOMIKA') — {{ $appSiteName ?? 'YOMIKA' }}</title>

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
            window.__yomikaServerWallpaper = serverWp;
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    borderRadius: {
                        panel: '28px',
                        card: '20px',
                    }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="{{ asset('css/liquid-glass.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    @stack('head')
</head>
<body
    x-data="yomikaShell()"
    @yomika-toast.window="showToast($event.detail.message, $event.detail.type || 'info')"
    @open-quick-add.window="openQuickAdd($event.detail)"
    @open-report.window="openReport($event.detail)"
    class="min-h-screen relative overflow-x-hidden pb-28 lg:pb-24"
>
    {{-- Inline SVG filter for optional Chromium .glass-lens refraction --}}
    <svg aria-hidden="true" style="position:absolute;width:0;height:0;overflow:hidden;">
        <defs>
            <filter id="lens" x="-10%" y="-10%" width="120%" height="120%">
                <feTurbulence type="fractalNoise" baseFrequency="0.012" numOctaves="2" seed="7" result="noise"/>
                <feDisplacementMap in="SourceGraphic" in2="noise" scale="10" xChannelSelector="R" yChannelSelector="G"/>
            </filter>
        </defs>
    </svg>

    {{-- Full-bleed Wallpaper Stage (dual layer for crossfade, max 8% neutral scrim) --}}
    <div class="wallpaper-stage" aria-hidden="true"></div>
    <div id="wp-layer-a" class="wallpaper-layer" style="opacity: 1;" aria-hidden="true"></div>
    <div id="wp-layer-b" class="wallpaper-layer" style="opacity: 0;" aria-hidden="true"></div>
    <div class="wallpaper-scrim" aria-hidden="true"></div>

    {{-- Flash Toasts --}}
    <div class="fixed top-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0">
        @if (session('toast'))
            <div x-data="{ open: true }" x-init="setTimeout(() => open = false, 4500)" x-show="open" x-transition
                 class="glass-strong px-4 py-3 flex items-center justify-between gap-3 pointer-events-auto text-sm font-medium">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ session('toast.type') === 'error' ? 'bg-rose-400' : (session('toast.type') === 'info' ? 'bg-cyan-300' : 'bg-[#22e564]') }}"></span>
                    <span>{{ session('toast.message') }}</span>
                </div>
                <button type="button" @click="open = false" class="opacity-70 hover:opacity-100 text-xs px-1">&times;</button>
            </div>
        @endif

        <template x-for="toast in toasts" :key="toast.id">
            <div x-transition class="glass-strong px-4 py-3 flex items-center justify-between gap-3 pointer-events-auto text-sm font-medium">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                          :class="toast.type === 'error' ? 'bg-rose-400' : (toast.type === 'info' ? 'bg-cyan-300' : 'bg-[#22e564]')"></span>
                    <span x-text="toast.message"></span>
                </div>
                <button type="button" @click="dismissToast(toast.id)" class="opacity-70 hover:opacity-100 text-xs px-1">&times;</button>
            </div>
        </template>
    </div>

    {{-- Main Shell Container --}}
    <div class="max-w-[1440px] mx-auto px-3 sm:px-6 pt-4 sm:pt-6 flex items-start gap-4 lg:gap-5">

        {{-- Floating Vertical Pill Nav (Desktop Left Rail, visionOS style) --}}
        @php
            $navItems = [
                ['route' => 'home', 'match' => 'home', 'label' => 'Home', 'auth' => false, 'icon' => 'M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z'],
                ['route' => 'library.index', 'match' => 'library.*', 'label' => 'Library', 'auth' => true, 'icon' => 'M4 5.5A1.5 1.5 0 015.5 4h13A1.5 1.5 0 0120 5.5v13a1.5 1.5 0 01-1.5 1.5h-13A1.5 1.5 0 014 18.5v-13zM8 8v8M12 8v8M16 8v8'],
                ['route' => 'catalog.index', 'match' => 'catalog.*|genres.*|creators.*', 'label' => 'Catalog', 'auth' => false, 'icon' => 'M4 6h16M4 12h16M4 18h10'],
                ['route' => 'collections.index', 'match' => 'collections.*', 'label' => 'Collections', 'auth' => true, 'icon' => 'M4 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v9a2 2 0 01-2 2H6a2 2 0 01-2-2V6z'],
                ['route' => 'journal.index', 'match' => 'journal.*|reviews.*', 'label' => 'Journal', 'auth' => true, 'icon' => 'M7 4h10a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2zm2 5h6m-6 4h6m-6 4h4'],
                ['route' => 'backlog.index', 'match' => 'backlog.*', 'label' => 'Backlog', 'auth' => true, 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['route' => 'shelf.index', 'match' => 'shelf.*', 'label' => 'Shelf', 'auth' => true, 'icon' => 'M5 4h4v16H5V4zm5 0h4v16h-4V4zm5 2l4 1-3 13-4-1 3-13z'],
                ['route' => 'stats.index', 'match' => 'stats.*|yearbook.*', 'label' => 'Stats', 'auth' => true, 'icon' => 'M5 19V11m5 8V6m5 13v-5m4 5V9'],
                ['route' => 'notifications.index', 'match' => 'notifications.*|activity.*', 'label' => 'Notifications', 'auth' => true, 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0'],
            ];
        @endphp

        <aside class="hidden lg:flex flex-col items-center gap-1.5 p-2 glass-pill glass-lens sticky top-6 shrink-0 z-30">
            @foreach ($navItems as $item)
                @if (! $item['auth'] || auth()->check())
                    @php $active = request()->routeIs(...explode('|', $item['match'])); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="nav-rail-item {{ $active ? 'is-active' : '' }}"
                       aria-label="{{ $item['label'] }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                        </svg>
                        @if ($item['route'] === 'notifications.index' && ($appUnreadCount ?? 0) > 0)
                            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#22e564]"></span>
                        @endif
                        <span class="nav-tooltip">{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach

            @if (auth()->user()?->isAdmin())
                <div class="w-6 h-px bg-white/25 my-1"></div>
                <a href="{{ route('admin.dashboard') }}"
                   class="nav-rail-item {{ request()->routeIs('admin.*') ? 'is-active' : '' }}"
                   aria-label="Admin">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V7l7-4z"/>
                    </svg>
                    <span class="nav-tooltip">Admin</span>
                </a>
            @endif
        </aside>

        {{-- Main Floating Glass Window --}}
        <div class="flex-1 min-w-0 glass overflow-visible">
            {{-- Optional Admin Announcement Banner --}}
            @if (! empty($appAnnouncement))
                <div class="px-5 py-2.5 border-b border-white/20 bg-white/10 rounded-t-[28px] flex items-center justify-between gap-3 text-xs sm:text-sm">
                    <div class="flex items-center gap-2 font-medium">
                        <span class="glass-badge badge-watching">Announcement</span>
                        <span>{{ $appAnnouncement }}</span>
                    </div>
                </div>
            @endif

            {{-- Top Glass Bar --}}
            <header class="px-4 sm:px-7 py-4 border-b border-white/15 flex flex-wrap items-center justify-between gap-3 relative z-40">
                <div class="flex items-center gap-5 min-w-0">
                    <a href="{{ route('home') }}" class="font-display text-2xl sm:text-3xl font-bold tracking-wide hover:opacity-90">
                        {{ $appSiteName ?? 'YOMIKA' }}
                    </a>

                    <nav class="hidden md:flex items-center gap-1 text-base font-medium">
                        <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('home') ? 'bg-white/20' : 'opacity-80 hover:opacity-100 hover:bg-white/10' }}">Discover</a>
                        <a href="{{ route('catalog.index') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('catalog.*') ? 'bg-white/20' : 'opacity-80 hover:opacity-100 hover:bg-white/10' }}">Catalog</a>
                        <a href="{{ route('reviews.public') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('reviews.public') ? 'bg-white/20' : 'opacity-80 hover:opacity-100 hover:bg-white/10' }}">Reviews</a>
                        @auth
                            <a href="{{ route('yearbook.current') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('yearbook.*') ? 'bg-white/20' : 'opacity-80 hover:opacity-100 hover:bg-white/10' }}">Yearbook</a>
                        @endauth
                    </nav>
                </div>

                {{-- Search + Notifications + User Pill --}}
                <div class="flex items-center gap-2.5 flex-1 sm:flex-initial justify-end">
                    <form action="{{ route('catalog.index') }}" method="GET"
                          x-data="searchSuggest({ url: '{{ route('catalog.suggest') }}', initial: @js(request('q', '')) })"
                          @click.outside="open = false"
                          @submit="if (activeIndex >= 0 && items[activeIndex]) { $event.preventDefault(); window.location.href = items[activeIndex].url; }"
                          class="relative w-full max-w-[280px] hidden sm:block">
                        <input type="search" name="q" x-model="query"
                               @input.debounce.180ms="fetchResults()"
                               @focus="if (items.length) open = true"
                               @keydown.arrow-down.prevent="move(1)"
                               @keydown.arrow-up.prevent="move(-1)"
                               @keydown.escape="open = false"
                               autocomplete="off"
                               placeholder="Search titles, studios..."
                               class="glass-input !py-1.5 !pl-9 !pr-3 !rounded-full text-sm">
                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 opacity-70 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>

                        {{-- Live Poster Suggestions Dropdown --}}
                        <div x-show="open && (loading || items.length > 0 || (searched && query.trim().length > 0))" x-cloak x-transition
                             class="glass-strong absolute right-0 sm:left-0 mt-2 w-80 sm:w-96 p-2 z-50 rounded-2xl overflow-hidden">
                            <div x-show="loading" class="px-3 py-3 text-xs opacity-75">Searching catalog...</div>

                            <div x-show="!loading && items.length === 0 && searched" class="px-3 py-3 text-xs opacity-75">
                                No matching titles found.
                            </div>

                            <div x-show="items.length > 0" class="max-h-80 overflow-y-auto space-y-1">
                                <template x-for="(item, idx) in items" :key="item.id">
                                    <a :href="item.url"
                                       @mouseenter="activeIndex = idx"
                                       :class="activeIndex === idx ? 'bg-white/20' : 'hover:bg-white/15'"
                                       class="flex items-center gap-3 p-2 rounded-xl transition">
                                        <img :src="item.cover_url" :alt="item.title" class="w-10 h-14 object-cover rounded-lg border border-white/25 shrink-0 shadow">
                                        <div class="min-w-0 flex-1">
                                            <div class="font-semibold text-sm truncate" x-text="item.title"></div>
                                            <div class="text-xs opacity-75 truncate" x-text="item.meta"></div>
                                        </div>
                                    </a>
                                </template>
                            </div>

                            <button type="submit" x-show="query.trim().length > 0"
                                    class="w-full text-left px-3 py-2 mt-1 border-t border-white/15 text-xs font-semibold opacity-85 hover:opacity-100 hover:bg-white/10 rounded-xl transition">
                                See all catalog results for &ldquo;<span x-text="query.trim()"></span>&rdquo; &rarr;
                            </button>
                        </div>
                    </form>

                    @auth
                        {{-- Notifications Bell Dropdown --}}
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open"
                                    class="glass-btn !px-2.5 !py-2 relative" aria-label="Notifications">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/>
                                </svg>
                                @if (($appUnreadCount ?? 0) > 0)
                                    <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#22e564] text-[#05230f] text-[10px] font-bold flex items-center justify-center shadow">
                                        {{ $appUnreadCount > 9 ? '9+' : $appUnreadCount }}
                                    </span>
                                @endif
                            </button>

                            <div x-show="open" x-cloak @click.outside="open = false" x-transition
                                 class="glass-strong absolute right-0 mt-2 w-80 p-3 z-50">
                                <div class="flex items-center justify-between pb-2 mb-2 border-b border-white/15">
                                    <span class="text-sm font-bold">Notifications</span>
                                    <div class="flex items-center gap-2 text-xs">
                                        @if (($appUnreadCount ?? 0) > 0)
                                            <form action="{{ route('notifications.readAll') }}" method="POST">
                                                @csrf
                                                <button type="submit" class="underline opacity-80 hover:opacity-100">Mark all read</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('notifications.index') }}" class="underline opacity-80 hover:opacity-100">View all</a>
                                    </div>
                                </div>
                                <div class="space-y-2 max-h-64 overflow-y-auto">
                                    @forelse ($appUnreadNotifications ?? [] as $notif)
                                        <a href="{{ $notif->data['action_url'] ?? route('notifications.index') }}"
                                           class="block p-2.5 rounded-xl bg-white/10 hover:bg-white/20 transition text-xs">
                                            <div class="font-semibold">{{ $notif->data['title'] ?? 'Notification' }}</div>
                                            <div class="opacity-80 mt-0.5 line-clamp-2">{{ $notif->data['message'] ?? '' }}</div>
                                        </a>
                                    @empty
                                        <p class="text-xs opacity-75 py-4 text-center">You're all caught up.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        {{-- User Pill Menu --}}
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open"
                                    class="glass-btn !py-1.5 !pl-2.5 !pr-3.5 flex items-center gap-2.5">
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-7 h-7 rounded-full object-cover border border-white/45 shrink-0">
                                <span class="text-sm font-semibold hidden sm:inline">{{ auth()->user()->name }}</span>
                                <svg class="w-3.5 h-3.5 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open" x-cloak @click.outside="open = false" x-transition
                                 class="glass-strong absolute right-0 mt-2 w-56 p-2 z-50 text-sm">
                                <div class="px-3 py-2 border-b border-white/15 mb-1">
                                    <div class="font-bold truncate">{{ auth()->user()->name }}</div>
                                    <div class="text-xs opacity-75 truncate">{{ '@' . auth()->user()->username }}</div>
                                </div>
                                <a href="{{ route('profile.show') }}" class="block px-3 py-2 rounded-xl hover:bg-white/15">Profile</a>
                                <a href="{{ route('settings.edit') }}" class="block px-3 py-2 rounded-xl hover:bg-white/15">Settings</a>
                                <a href="{{ route('progress.history') }}" class="block px-3 py-2 rounded-xl hover:bg-white/15">Progress History</a>
                                <a href="{{ route('activity.index') }}" class="block px-3 py-2 rounded-xl hover:bg-white/15">Activity Log</a>
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-xl hover:bg-white/15 text-[#22e564] font-semibold">Admin Panel</a>
                                @endif
                                <div class="border-t border-white/15 mt-1 pt-1">
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-3 py-2 rounded-xl hover:bg-rose-500/25 text-rose-200 font-medium">Sign Out</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="glass-btn text-sm">Sign In</a>
                        @if ($appRegistrationOpen ?? true)
                            <a href="{{ route('register') }}" class="glass-btn-primary text-sm">Get Started</a>
                        @endif
                    @endauth
                </div>
            </header>

            {{-- Page Body --}}
            <main class="p-4 sm:p-7 relative z-10">
                @if ($errors->any())
                    <div class="glass-card border-rose-400/50 bg-rose-500/15 p-4 mb-5 text-sm">
                        <div class="font-bold mb-1">Please review the highlighted fields:</div>
                        <ul class="list-disc list-inside space-y-0.5 opacity-90">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Floating Bottom "Continue" Pill Mini-Player (visionOS style) --}}
    @auth
        @if ($appContinueEntry && $appContinueEntry->title)
            @php
                $cEntry = $appContinueEntry;
                $cTitle = $cEntry->title;
                $cMetric = $cEntry->activeMetric();
                $cVal = $cEntry->currentProgressValue($cMetric);
                $cTotal = $cEntry->totalProgressTarget($cMetric);
                $cPct = $cEntry->progressPercent($cMetric);
            @endphp
            <div x-data="{
                    value: {{ $cVal }},
                    total: {{ $cTotal !== null ? $cTotal : 'null' }},
                    percent: {{ $cPct }},
                    metric: '{{ $cMetric->value }}',
                    unit: '{{ $cMetric->singularLabel() }}',
                    busy: false,
                    async increment() {
                        if (this.busy || (this.total !== null && this.value >= this.total)) return;
                        this.busy = true;
                        const prev = this.value;
                        this.value = prev + 1;
                        if (this.total) this.percent = Math.min(100, Math.round((this.value / this.total) * 100));
                        try {
                            const res = await fetch('{{ route('library.progress', $cEntry) }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                },
                                body: JSON.stringify({ metric: this.metric, delta: 1 })
                            });
                            const data = await res.json();
                            if (!res.ok) throw new Error(data.message || 'Update failed');
                            this.value = data.value;
                            this.percent = data.percent;
                            window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: data.message, type: 'success' } }));
                            window.dispatchEvent(new CustomEvent('yomika-progress-synced', { detail: { entryId: {{ $cEntry->id }}, ...data } }));
                        } catch (e) {
                            this.value = prev;
                            window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: e.message || 'Could not update progress', type: 'error' } }));
                        } finally {
                            this.busy = false;
                        }
                    }
                 }"
                 class="fixed bottom-16 lg:bottom-4 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-1.5rem)] max-w-lg px-2">
                <div class="glass-pill continue-pill glass-lens px-3 py-2 flex items-center gap-3">
                    <a href="{{ route('catalog.show', $cTitle->slug) }}" class="shrink-0">
                        <img src="{{ $cTitle->cover_url }}" alt="{{ $cTitle->title }}" class="w-10 h-14 object-cover rounded-xl border border-white/30 shadow">
                    </a>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('catalog.show', $cTitle->slug) }}" class="font-bold text-sm truncate hover:underline">
                                {{ $cTitle->title }}
                            </a>
                            <span class="text-xs opacity-80 shrink-0 font-semibold">
                                <span x-text="unit"></span> <span x-text="value"></span> / <span x-text="total ?? '?'"></span>
                            </span>
                        </div>
                        <div class="glass-progress mt-1.5">
                            <div class="glass-progress-fill" :style="'width: ' + percent + '%'"></div>
                        </div>
                    </div>
                    <button type="button" @click="increment()" :disabled="busy || (total !== null && value >= total)"
                            class="glass-btn-primary !px-3.5 !py-2 text-xs shrink-0 disabled:opacity-50">
                        +1 <span x-text="unit"></span>
                    </button>
                </div>
            </div>
        @endif
    @endauth

    {{-- Mobile Bottom Tab Bar --}}
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 glass-pill !rounded-none !rounded-t-2xl px-2 py-1.5 flex items-center justify-around border-b-0">
        <a href="{{ route('home') }}" class="flex flex-col items-center p-1.5 text-[11px] {{ request()->routeIs('home') ? 'font-bold text-white' : 'opacity-75' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z"/></svg>
            <span>Home</span>
        </a>
        <a href="{{ route('catalog.index') }}" class="flex flex-col items-center p-1.5 text-[11px] {{ request()->routeIs('catalog.*') ? 'font-bold text-white' : 'opacity-75' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
            <span>Catalog</span>
        </a>
        @auth
            <a href="{{ route('library.index') }}" class="flex flex-col items-center p-1.5 text-[11px] {{ request()->routeIs('library.*') ? 'font-bold text-white' : 'opacity-75' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A1.5 1.5 0 015.5 4h13A1.5 1.5 0 0120 5.5v13a1.5 1.5 0 01-1.5 1.5h-13A1.5 1.5 0 014 18.5v-13z"/></svg>
                <span>Library</span>
            </a>
            <a href="{{ route('backlog.index') }}" class="flex flex-col items-center p-1.5 text-[11px] {{ request()->routeIs('backlog.*') ? 'font-bold text-white' : 'opacity-75' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Backlog</span>
            </a>
            <a href="{{ route('stats.index') }}" class="flex flex-col items-center p-1.5 text-[11px] {{ request()->routeIs('stats.*') ? 'font-bold text-white' : 'opacity-75' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 19V11m5 8V6m5 13v-5m4 5V9"/></svg>
                <span>Stats</span>
            </a>
        @else
            <a href="{{ route('login') }}" class="flex flex-col items-center p-1.5 text-[11px] opacity-85">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                <span>Sign In</span>
            </a>
        @endauth
    </nav>

    {{-- Global Quick-Add to Library Modal --}}
    @auth
        <div x-show="quickAdd.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/35">
            <div @click.outside="quickAdd.open = false" class="glass-strong w-full max-w-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold truncate" x-text="'Add ' + quickAdd.titleName"></h3>
                    <button type="button" @click="quickAdd.open = false" class="opacity-70 hover:opacity-100 text-xl">&times;</button>
                </div>
                <form action="{{ route('library.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="title_id" :value="quickAdd.titleId">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1.5">Status</label>
                        <select name="status" x-model="quickAdd.status" class="glass-input">
                            <template x-for="opt in quickAddOptions()" :key="opt.value">
                                <option :value="opt.value" x-text="opt.label"></option>
                            </template>
                        </select>
                    </div>
                    <div x-show="quickAdd.status === 'plan_to_watch' || quickAdd.status === 'plan_to_read'">
                        <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1.5">Backlog Priority</label>
                        <select name="priority" class="glass-input">
                            <option value="">No priority</option>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                        </select>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="quickAdd.open = false" class="glass-btn">Cancel</button>
                        <button type="submit" class="glass-btn-primary">Save to Library</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Global Report Modal --}}
        <div x-show="reportModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/35">
            <div @click.outside="reportModal.open = false" class="glass-strong w-full max-w-md p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Report Content</h3>
                    <button type="button" @click="reportModal.open = false" class="opacity-70 hover:opacity-100 text-xl">&times;</button>
                </div>
                <p class="text-xs opacity-80 mb-3" x-text="'Reporting: ' + reportModal.label"></p>
                <form action="{{ route('reports.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="reportable_type" :value="reportModal.type">
                    <input type="hidden" name="reportable_id" :value="reportModal.id">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1.5">Reason</label>
                        <textarea name="reason" rows="3" required minlength="5" placeholder="Describe the issue (spoilers unmarked, spam, inaccurate info...)" class="glass-input"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" @click="reportModal.open = false" class="glass-btn">Cancel</button>
                        <button type="submit" class="glass-btn-primary">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    @endauth

    <script>
        window.yomikaGlass = {
            defaults: { blur: 18, fillAlpha: 0.035, tintAlpha: 0.16, textMode: 'light', wallpaperUrl: null },
            load() {
                try {
                    const raw = localStorage.getItem('yomika_glass_v2');
                    return Object.assign({}, this.defaults, raw ? JSON.parse(raw) : {});
                } catch (e) {
                    return Object.assign({}, this.defaults);
                }
            },
            apply(cfg) {
                const root = document.documentElement;
                root.style.setProperty('--glass-blur', cfg.blur + 'px');
                root.style.setProperty('--glass-fill-alpha', cfg.fillAlpha);
                root.style.setProperty('--glass-tint-alpha', cfg.tintAlpha);
                if (cfg.textMode === 'dark') {
                    root.setAttribute('data-text-mode', 'dark');
                } else {
                    root.removeAttribute('data-text-mode');
                }
                const targetUrl = cfg.wallpaperUrl || window.__yomikaServerWallpaper;
                this.crossfadeWallpaper(targetUrl);
                try {
                    localStorage.setItem('yomika_glass_v2', JSON.stringify(cfg));
                } catch (e) {}
            },
            reset() {
                try { localStorage.removeItem('yomika_glass_v2'); } catch (e) {}
                const cfg = Object.assign({}, this.defaults);
                this.apply(cfg);
                return cfg;
            },
            crossfadeWallpaper(url) {
                const wpValue = url ? 'url("' + url + '")' : 'none';
                const layerA = document.getElementById('wp-layer-a');
                const layerB = document.getElementById('wp-layer-b');
                if (layerA && layerB) {
                    layerB.style.backgroundImage = wpValue;
                    layerB.style.opacity = '1';
                    setTimeout(() => {
                        document.documentElement.style.setProperty('--wallpaper', wpValue);
                        layerA.style.backgroundImage = wpValue;
                        layerB.style.opacity = '0';
                    }, 550);
                } else {
                    document.documentElement.style.setProperty('--wallpaper', wpValue);
                }
            }
        };

        function yomikaShell() {
            return {
                toasts: [],
                quickAdd: { open: false, titleId: null, titleName: '', mediaType: 'anime', status: 'watching' },
                reportModal: { open: false, type: 'journal_entry', id: null, label: '' },
                showToast(message, type = 'info') {
                    const id = Date.now() + Math.random();
                    this.toasts.push({ id, message, type });
                    setTimeout(() => this.dismissToast(id), 4500);
                },
                dismissToast(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                },
                openQuickAdd(detail) {
                    this.quickAdd.titleId = detail.titleId;
                    this.quickAdd.titleName = detail.titleName;
                    this.quickAdd.mediaType = detail.mediaType || 'anime';
                    this.quickAdd.status = detail.currentStatus || (this.quickAdd.mediaType === 'manga' ? 'reading' : 'watching');
                    this.quickAdd.open = true;
                },
                quickAddOptions() {
                    if (this.quickAdd.mediaType === 'manga') {
                        return [
                            { value: 'reading', label: 'Reading' },
                            { value: 'completed', label: 'Completed' },
                            { value: 'on_hold', label: 'On Hold' },
                            { value: 'dropped', label: 'Dropped' },
                            { value: 'plan_to_read', label: 'Plan to Read' }
                        ];
                    }
                    if (this.quickAdd.mediaType === 'both') {
                        return [
                            { value: 'watching', label: 'Watching' },
                            { value: 'reading', label: 'Reading' },
                            { value: 'completed', label: 'Completed' },
                            { value: 'on_hold', label: 'On Hold' },
                            { value: 'dropped', label: 'Dropped' },
                            { value: 'plan_to_watch', label: 'Plan to Watch' },
                            { value: 'plan_to_read', label: 'Plan to Read' }
                        ];
                    }
                    return [
                        { value: 'watching', label: 'Watching' },
                        { value: 'completed', label: 'Completed' },
                        { value: 'on_hold', label: 'On Hold' },
                        { value: 'dropped', label: 'Dropped' },
                        { value: 'plan_to_watch', label: 'Plan to Watch' }
                    ];
                },
                openReport(detail) {
                    this.reportModal.type = detail.type;
                    this.reportModal.id = detail.id;
                    this.reportModal.label = detail.label || 'Item';
                    this.reportModal.open = true;
                }
            };
        }

        function searchSuggest(cfg) {
            return {
                url: cfg.url,
                query: cfg.initial || '',
                items: [],
                open: false,
                loading: false,
                searched: false,
                activeIndex: -1,
                async fetchResults() {
                    const q = this.query.trim();
                    if (q.length < 1) {
                        this.items = [];
                        this.open = false;
                        this.searched = false;
                        return;
                    }
                    this.loading = true;
                    this.open = true;
                    try {
                        const res = await fetch(this.url + '?q=' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        this.items = Array.isArray(data.results) ? data.results : [];
                        this.searched = true;
                        this.activeIndex = -1;
                    } catch (e) {
                        this.items = [];
                    } finally {
                        this.loading = false;
                    }
                },
                move(step) {
                    if (!this.open || this.items.length === 0) return;
                    this.activeIndex = (this.activeIndex + step + this.items.length) % this.items.length;
                }
            };
        }
    </script>
    @stack('scripts')
</body>
</html>
