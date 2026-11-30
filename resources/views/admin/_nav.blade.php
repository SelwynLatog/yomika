@php
    $adminLinks = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard'],
        ['route' => 'admin.users.index', 'label' => 'Users'],
        ['route' => 'admin.titles.index', 'label' => 'Titles'],
        ['route' => 'admin.genres.index', 'label' => 'Genres'],
        ['route' => 'admin.creators.index', 'label' => 'Creators'],
        ['route' => 'admin.reports.index', 'label' => 'Reports'],
        ['route' => 'admin.activity.index', 'label' => 'Activity Log'],
        ['route' => 'admin.settings.index', 'label' => 'Settings'],
    ];
@endphp

<div class="glass-tabs mb-6">
    @foreach ($adminLinks as $link)
        <a href="{{ route($link['route']) }}"
           class="glass-tab {{ request()->routeIs(str_replace('.index', '.*', $link['route'])) ? 'is-active' : '' }}">
            {{ $link['label'] }}
        </a>
    @endforeach
</div>
