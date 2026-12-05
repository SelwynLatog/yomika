{{-- Sub-navigation shared by the pages of one primary section. --}}
@props(['section'])

@php
    $sections = [
        'library' => [
            ['route' => 'library.index', 'match' => 'library.index', 'label' => 'Entries'],
            ['route' => 'backlog.index', 'match' => 'backlog.*', 'label' => 'Backlog'],
            ['route' => 'shelf.index', 'match' => 'shelf.*', 'label' => 'Shelf'],
            ['route' => 'collections.index', 'match' => 'collections.*', 'label' => 'Collections'],
            ['route' => 'progress.history', 'match' => 'progress.history', 'label' => 'History'],
        ],
        'journal' => [
            ['route' => 'journal.index', 'match' => 'journal.*', 'label' => 'My Journal'],
            ['route' => 'reviews.public', 'match' => 'reviews.public', 'label' => 'Community Reviews'],
        ],
        'stats' => [
            ['route' => 'stats.index', 'match' => 'stats.index', 'label' => 'Overview'],
            ['route' => 'yearbook.current', 'match' => 'yearbook.*', 'label' => 'Yearbook'],
        ],
        'inbox' => [
            ['route' => 'notifications.index', 'match' => 'notifications.*', 'label' => 'Notifications'],
            ['route' => 'activity.index', 'match' => 'activity.*', 'label' => 'Activity'],
        ],
    ];
@endphp

<nav aria-label="Section" {{ $attributes->merge(['class' => 'flex flex-wrap gap-1.5 mb-5']) }}>
    @foreach ($sections[$section] as $link)
        @php $active = request()->routeIs($link['match']); @endphp
        <a href="{{ route($link['route']) }}" @if ($active) aria-current="page" @endif class="section-link">{{ $link['label'] }}</a>
    @endforeach
</nav>
