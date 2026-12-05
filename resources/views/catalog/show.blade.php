@extends('layouts.app')

@section('title', $title->title)

@section('content')
    @php
        $activeTab = request('tab', 'overview');
        if (! in_array($activeTab, ['overview', 'related', 'my-entry', 'reviews'], true)) {
            $activeTab = 'overview';
        }
    @endphp

    <div x-data="{ tab: '{{ $activeTab }}', confirmRemove: false }">
        {{-- Title Hero --}}
        <div class="grid grid-cols-1 md:grid-cols-[220px_1fr] gap-6 mb-7 items-start">
            <div class="poster-card max-w-[220px] mx-auto md:mx-0 w-full">
                <img src="{{ $title->cover_url }}" alt="{{ $title->title }}">
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2.5">
                    <span class="glass-badge">{{ $title->media_type->label() }}</span>
                    @if ($title->format)
                        <span class="glass-badge">{{ $title->format }}</span>
                    @endif
                    <span class="glass-badge">{{ $title->publication_status->label() }}</span>
                    @if ($title->release_year)
                        <span class="glass-badge">{{ $title->release_year }}</span>
                    @endif
                    @if ($title->library_entries_avg_rating)
                        <span class="glass-badge badge-completed">★ {{ number_format((float) $title->library_entries_avg_rating, 2) }} ({{ $title->library_entries_count }})</span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">{{ $title->title }}</h1>
                @if ($title->alternative_title)
                    <p class="text-sm opacity-75 mt-1">{{ $title->alternative_title }}</p>
                @endif

                <div class="flex flex-wrap gap-1.5 mt-3">
                    @foreach ($title->genres as $genre)
                        <a href="{{ route('genres.show', $genre->slug) }}" class="glass-badge hover:bg-white/25 transition">
                            {{ $genre->name }}
                        </a>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4 text-xs">
                    @if ($title->episodes_total)
                        <div class="glass-card p-3">
                            <div class="opacity-70 uppercase tracking-wider">Episodes</div>
                            <div class="text-base font-bold mt-0.5">{{ $title->episodes_total }}</div>
                        </div>
                    @endif
                    @if ($title->chapters_total)
                        <div class="glass-card p-3">
                            <div class="opacity-70 uppercase tracking-wider">Chapters</div>
                            <div class="text-base font-bold mt-0.5">{{ $title->chapters_total }}</div>
                        </div>
                    @endif
                    @if ($title->volumes_total)
                        <div class="glass-card p-3">
                            <div class="opacity-70 uppercase tracking-wider">Volumes</div>
                            <div class="text-base font-bold mt-0.5">{{ $title->volumes_total }}</div>
                        </div>
                    @endif
                    <div class="glass-card p-3">
                        <div class="opacity-70 uppercase tracking-wider">In Libraries</div>
                        <div class="text-base font-bold mt-0.5">{{ $title->library_entries_count }}</div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 mt-5">
                    @auth
                        @if ($userEntry)
                            <button type="button" @click="tab = 'my-entry'" class="glass-btn-primary">
                                In Library: {{ $userEntry->status->label() }}
                            </button>
                            <form action="{{ route('library.favorite', $userEntry) }}" method="POST">
                                @csrf
                                <button type="submit" class="glass-btn">
                                    {{ $userEntry->is_favorite ? '♥ Favorited' : '♡ Favorite' }}
                                </button>
                            </form>
                        @else
                            <button type="button"
                                    @click="$dispatch('open-quick-add', { titleId: {{ $title->id }}, titleName: @js($title->title), mediaType: '{{ $title->media_type->value }}' })"
                                    class="glass-btn-primary">
                                + Add to My Library
                            </button>
                        @endif

                        {{-- Add to Collection Dropdown --}}
                        @if ($userCollections->isNotEmpty())
                            <div class="relative" x-data="{ open: false }">
                                <button type="button" @click="open = !open" class="glass-btn">+ Collection</button>
                                <div x-show="open" x-cloak @click.outside="open = false" class="glass-strong absolute left-0 mt-2 w-64 p-3 z-40 space-y-1.5 text-xs">
                                    <div class="font-bold pb-1 border-b border-white/15">Add to Collection</div>
                                    @foreach ($userCollections as $col)
                                        @php $inCol = in_array($col->id, $titleCollectionIds, true); @endphp
                                        @if ($inCol)
                                            <form action="{{ route('collections.titles.remove', [$col, $title]) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full text-left px-2.5 py-1.5 rounded-lg bg-white/15 hover:bg-rose-500/20 flex items-center justify-between">
                                                    <span class="truncate">{{ $col->name }}</span>
                                                    <span class="text-[#22e564]">✓</span>
                                                </button>
                                            </form>
                                        @else
                                            <form action="{{ route('collections.titles.add', $col) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="title_id" value="{{ $title->id }}">
                                                <button type="submit" class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-white/15 flex items-center justify-between">
                                                    <span class="truncate">{{ $col->name }}</span>
                                                    <span class="opacity-65">+</span>
                                                </button>
                                            </form>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <a href="{{ route('journal.create', ['title_id' => $title->id]) }}" class="glass-btn">Write Review / Note</a>
                        <button type="button" @click="$dispatch('open-report', { type: 'title', id: {{ $title->id }}, label: @js($title->title) })" class="glass-btn text-xs opacity-80">Report</button>
                    @endauth

                    @if (auth()->user()?->isAdmin())
                        <a href="{{ route('admin.titles.edit', $title) }}" class="glass-btn text-xs">Edit in Admin</a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Underline Tabs --}}
        <div class="glass-tabs mb-6">
            <button type="button" @click="tab = 'overview'" class="glass-tab" :class="tab === 'overview' && 'is-active'">Overview</button>
            <button type="button" @click="tab = 'related'" class="glass-tab" :class="tab === 'related' && 'is-active'">Related ({{ $relatedTitles->count() }})</button>
            <button type="button" @click="tab = 'my-entry'" class="glass-tab" :class="tab === 'my-entry' && 'is-active'">My Entry</button>
            <button type="button" @click="tab = 'reviews'" class="glass-tab" :class="tab === 'reviews' && 'is-active'">Reviews ({{ $publicReviews->total() }})</button>
        </div>

        {{-- Overview Tab --}}
        <div x-show="tab === 'overview'" class="space-y-6">
            <div class="glass-card p-5">
                <h2 class="text-base font-bold mb-2">Synopsis</h2>
                <p class="text-sm leading-relaxed opacity-90 whitespace-pre-line">{{ $title->synopsis ?: 'Not synced yet.' }}</p>
            </div>

            @if ($title->creators->isNotEmpty())
                <div class="glass-card p-5">
                    <h2 class="text-base font-bold mb-3">Studios &amp; Creators</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($title->creators as $creator)
                            <a href="{{ route('creators.show', $creator->slug) }}" class="glass-btn !py-1.5 !px-3.5 text-xs">
                                <span class="opacity-70">{{ $creator->kind->label() }}:</span>
                                <span>{{ $creator->name }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Related Tab --}}
        <div x-show="tab === 'related'" x-cloak>
            @if ($relatedTitles->isEmpty())
                <x-empty-state title="No linked relations yet" description="Sequels, prequels, and adaptations linked to this work appear here." />
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($relatedTitles as $rel)
                        <a href="{{ route('catalog.show', $rel->title->slug) }}" class="glass-card p-3.5 flex items-center gap-3.5 hover:bg-white/20 transition">
                            <img src="{{ $rel->title->cover_url }}" alt="{{ $rel->title->title }}" class="w-16 h-24 object-cover rounded-xl border border-white/25 shadow-sm shrink-0">
                            <div class="min-w-0">
                                <span class="glass-badge mb-1.5">{{ $rel->label }}</span>
                                <div class="font-bold text-sm line-clamp-2">{{ $rel->title->title }}</div>
                                <div class="text-xs opacity-75 mt-0.5">{{ $rel->title->format ?? $rel->title->media_type->label() }} {{ $rel->title->release_year ? '· ' . $rel->title->release_year : '' }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- My Entry Tab --}}
        <div x-show="tab === 'my-entry'" x-cloak class="space-y-6">
            @guest
                <x-empty-state title="Sign in to track this title" description="Track episodes, chapters, personal tags, ratings, and completion dates." actionLabel="Sign In" :actionHref="route('login')" />
            @else
                @if (! $userEntry)
                    <div class="glass-card p-6 text-center">
                        <p class="text-sm opacity-85 mb-4">This title is not in your personal library yet.</p>
                        <button type="button"
                                @click="$dispatch('open-quick-add', { titleId: {{ $title->id }}, titleName: @js($title->title), mediaType: '{{ $title->media_type->value }}' })"
                                class="glass-btn-primary">
                            + Add to Library
                        </button>
                    </div>
                @else
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <form action="{{ route('library.update', $userEntry) }}" method="POST" class="glass-card p-5 space-y-4">
                            @csrf
                            @method('PATCH')
                            <h3 class="text-base font-bold">Edit My Library Entry</h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="entry-status" class="field-label">Status</label>
                                    <select id="entry-status" name="status" class="glass-input text-sm">
                                        @foreach (\App\Enums\LibraryStatus::forMediaType($title->media_type) as $st)
                                            <option value="{{ $st->value }}" @selected($userEntry->status === $st)>{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-field-error name="status" />
                                </div>
                                <div>
                                    <label for="entry-rating" class="field-label">Rating (1 - 10)</label>
                                    <select id="entry-rating" name="rating" class="glass-input text-sm">
                                        <option value="">Unrated</option>
                                        @for ($r = 10; $r >= 1; $r--)
                                            <option value="{{ $r }}" @selected((int) $userEntry->rating === $r)>{{ $r }} / 10</option>
                                        @endfor
                                    </select>
                                    <x-field-error name="rating" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                @if ($title->media_type->supportsAnime())
                                    <div>
                                        <label for="entry-episodes-watched" class="field-label">
                                            Episodes {{ $title->episodes_total ? '(max ' . $title->episodes_total . ')' : '' }}
                                        </label>
                                        <input id="entry-episodes-watched" type="number" name="episodes_watched" min="0" @if($title->episodes_total) max="{{ $title->episodes_total }}" @endif value="{{ $userEntry->episodes_watched }}" class="glass-input text-sm">
                                        <x-field-error name="episodes_watched" />
                                    </div>
                                @endif
                                @if ($title->media_type->supportsManga())
                                    <div>
                                        <label for="entry-chapters-read" class="field-label">
                                            Chapters {{ $title->chapters_total ? '(max ' . $title->chapters_total . ')' : '' }}
                                        </label>
                                        <input id="entry-chapters-read" type="number" name="chapters_read" min="0" @if($title->chapters_total) max="{{ $title->chapters_total }}" @endif value="{{ $userEntry->chapters_read }}" class="glass-input text-sm">
                                        <x-field-error name="chapters_read" />
                                    </div>
                                    <div>
                                        <label for="entry-volumes-read" class="field-label">
                                            Volumes {{ $title->volumes_total ? '(max ' . $title->volumes_total . ')' : '' }}
                                        </label>
                                        <input id="entry-volumes-read" type="number" name="volumes_read" min="0" @if($title->volumes_total) max="{{ $title->volumes_total }}" @endif value="{{ $userEntry->volumes_read }}" class="glass-input text-sm">
                                        <x-field-error name="volumes_read" />
                                    </div>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="entry-started-on" class="field-label">Started On</label>
                                    <input id="entry-started-on" type="date" name="started_on" value="{{ $userEntry->started_on?->format('Y-m-d') }}" class="glass-input text-sm">
                                    <x-field-error name="started_on" />
                                </div>
                                <div>
                                    <label for="entry-completed-on" class="field-label">Completed On</label>
                                    <input id="entry-completed-on" type="date" name="completed_on" value="{{ $userEntry->completed_on?->format('Y-m-d') }}" class="glass-input text-sm">
                                    <x-field-error name="completed_on" />
                                </div>
                                <div>
                                    <label for="entry-priority" class="field-label">Backlog Priority</label>
                                    <select id="entry-priority" name="priority" class="glass-input text-sm">
                                        <option value="">None</option>
                                        @foreach (\App\Enums\PriorityLevel::cases() as $prio)
                                            <option value="{{ $prio->value }}" @selected($userEntry->priority === $prio)>{{ $prio->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-field-error name="priority" />
                                </div>
                            </div>

                            <div>
                                <label for="entry-tags" class="field-label">Personal Tags (comma separated)</label>
                                <input id="entry-tags" type="text" name="tags" value="{{ $userEntry->tags->pluck('name')->implode(', ') }}" placeholder="masterpiece, marathon, cozy" class="glass-input text-sm">
                                <x-field-error name="tags" />
                            </div>

                            <x-toggle name="is_favorite" :checked="$userEntry->is_favorite" label="Mark as Favorite" description="Feature this title among your favorites." />

                            <div class="flex items-center justify-between pt-2">
                                <button type="button" @click="confirmRemove = true" class="glass-btn text-xs text-rose-200 hover:bg-rose-500/25">
                                    Remove from Library
                                </button>
                                <button type="submit" class="glass-btn-primary">Save Entry</button>
                            </div>
                        </form>

                        <div class="space-y-4">
                            <div class="glass-card p-5">
                                <h3 class="text-base font-bold mb-3">Progress History</h3>
                                @if ($userEntry->progressLogs->isEmpty())
                                    <p class="text-xs opacity-75">No progress changes logged yet.</p>
                                @else
                                    <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                        @foreach ($userEntry->progressLogs as $log)
                                            <div class="flex items-center justify-between text-xs py-1.5 border-b border-white/10">
                                                <span>
                                                    <span class="font-semibold">{{ $log->metric->label() }}</span>:
                                                    {{ $log->from_value }} &rarr; <span class="font-bold text-[#22e564]">{{ $log->to_value }}</span>
                                                </span>
                                                <span class="opacity-70">{{ $log->logged_at?->format('M j, Y H:i') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @if ($userJournals->isNotEmpty())
                                <div class="glass-card p-5">
                                    <h3 class="text-base font-bold mb-3">My Notes &amp; Reviews for This Title</h3>
                                    <div class="space-y-3">
                                        @foreach ($userJournals as $j)
                                            <div class="p-3 rounded-xl bg-white/10 text-xs">
                                                <div class="flex items-center justify-between">
                                                    <span class="glass-badge">{{ $j->kind->label() }}</span>
                                                    <a href="{{ route('journal.edit', $j) }}" class="underline opacity-80">Edit</a>
                                                </div>
                                                <div class="font-bold text-sm mt-1.5">{{ $j->heading }}</div>
                                                <p class="opacity-85 mt-1">{{ $j->body }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Confirm Remove Modal --}}
                    <x-modal show="confirmRemove" title="Remove from Library?">
                        <p class="text-sm opacity-85">
                            Removing <strong>{{ $title->title }}</strong> deletes its progress logs and library tags, while keeping your journal entries, reviews, and collections intact.
                        </p>
                        <div class="flex items-center justify-end gap-2 mt-5">
                            <button type="button" @click="confirmRemove = false" class="glass-btn">Cancel</button>
                            <form action="{{ route('library.destroy', $userEntry) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="glass-btn bg-rose-500/35 border-rose-300/60">Confirm Removal</button>
                            </form>
                        </div>
                    </x-modal>
                @endif
            @endguest
        </div>

        {{-- Reviews Tab --}}
        <div x-show="tab === 'reviews'" x-cloak class="space-y-4">
            @forelse ($publicReviews as $review)
                <div class="glass-card p-5" x-data="{ reveal: {{ $review->contains_spoilers ? 'false' : 'true' }} }">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs opacity-80">
                        <div class="flex items-center gap-2">
                            <span class="font-bold">{{ $review->user->name }} ({{ '@' . $review->user->username }})</span>
                            <span>&middot; {{ $review->entry_date?->format('M j, Y') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($review->rating)
                                <span class="glass-badge badge-completed">★ {{ $review->rating }}/10</span>
                            @endif
                            @if ($review->contains_spoilers)
                                <span class="glass-badge badge-dropped">Spoilers</span>
                            @endif
                            @auth
                                @if ((int) $review->user_id !== (int) auth()->id())
                                    <button type="button"
                                            @click="$dispatch('open-report', { type: 'journal_entry', id: {{ $review->id }}, label: @js($review->heading) })"
                                            class="underline opacity-75 hover:opacity-100">Report</button>
                                @endif
                            @endauth
                        </div>
                    </div>

                    <h3 class="text-base font-bold mt-2">{{ $review->heading }}</h3>
                    <div class="mt-2 relative">
                        <p class="text-sm leading-relaxed whitespace-pre-line transition" :class="!reveal && 'blur-xs select-none'">{{ $review->body }}</p>
                        @if ($review->contains_spoilers)
                            <button type="button" x-show="!reveal" @click="reveal = true" class="mt-2 glass-btn text-xs">
                                Reveal Spoiler Review
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <x-empty-state title="No public reviews yet" description="Be the first to share a public review for this title." />
            @endforelse

            {{ $publicReviews->appends(['tab' => 'reviews'])->links() }}
        </div>
    </div>
@endsection
