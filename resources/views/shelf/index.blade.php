@extends('layouts.app')

@section('title', 'Physical Shelf')

@section('content')
    <div x-data="{ addOpen: false }">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold">Physical Manga Shelf</h1>
                <p class="text-xs sm:text-sm opacity-75 mt-0.5">Track owned volumes, missing gaps, editions, purchase spend, and loans.</p>
            </div>
            <button type="button" @click="addOpen = true" class="glass-btn-primary">+ Add Volume</button>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <x-stat-card title="Volumes Owned" :value="$totalOwned" accent />
            <x-stat-card title="Total Spend" :value="'$' . number_format($totalSpend, 2)" />
            <x-stat-card title="Lent Out" :value="$lentCount" />
            <x-stat-card title="Borrowed" :value="$borrowedCount" />
        </div>

        @if ($totalOwned > 0 || request()->filled('q') || request()->filled('loan_status'))
            <form action="{{ route('shelf.index') }}" method="GET" class="glass-card p-4 mb-6 flex flex-wrap items-center gap-3">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Filter by series..." class="glass-input flex-1 min-w-[200px] text-sm">
                <select name="loan_status" class="glass-input w-48 text-sm">
                    <option value="">All Loan Statuses</option>
                    @foreach (\App\Enums\LoanStatus::cases() as $ls)
                        <option value="{{ $ls->value }}" @selected(request('loan_status') === $ls->value)>{{ $ls->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="glass-btn-primary text-xs">Filter</button>
                <a href="{{ route('shelf.index') }}" class="glass-btn text-xs">Reset</a>
            </form>
        @endif

        @if ($series->isEmpty())
            <x-empty-state title="Your physical shelf is waiting" description="You haven't cataloged any physical manga volumes yet. Track owned tankobon, missing volumes, prices, and friend loans right here.">
                <x-slot:action>
                    <button type="button" @click="addOpen = true" class="glass-btn-primary">Add your first volume</button>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="space-y-6">
                @foreach ($series as $group)
                    @php $t = $group->title; @endphp
                    <div class="glass-card p-5">
                        <div class="flex flex-wrap items-start justify-between gap-4 mb-4">
                            <div class="flex items-center gap-4">
                                @if ($t)
                                    <a href="{{ route('catalog.show', $t->slug) }}" class="shrink-0">
                                        <img src="{{ $t->cover_url }}" alt="{{ $t->title }}" class="w-14 h-20 object-cover rounded-xl border border-white/25 shadow-sm">
                                    </a>
                                @endif
                                <div>
                                    <h2 class="text-lg font-bold">{{ $t?->title ?? 'Unknown Series' }}</h2>
                                    <div class="text-xs opacity-80 mt-0.5">
                                        {{ $group->owned_count }} of {{ $group->total_volumes ?? '?' }} volumes owned
                                        &middot; Spend: ${{ number_format($group->spend, 2) }}
                                    </div>
                                    <x-progress-bar :value="$group->owned_count" :total="$group->total_volumes" :percent="$group->completion_pct" class="mt-2 max-w-xs" />
                                </div>
                            </div>
                        </div>

                        {{-- Volume Grid --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-2.5">
                            @foreach ($group->volumes as $vol)
                                <div class="p-3 rounded-2xl bg-white/10 border border-white/20 flex flex-col justify-between text-xs" x-data="{ editOpen: false }">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-extrabold text-sm">Vol. {{ $vol->volume_number }}</span>
                                        <span class="glass-badge !text-[10px] {{ $vol->loan_status->value === 'lent' ? 'badge-on-hold' : ($vol->loan_status->value === 'borrowed' ? 'badge-reading' : 'badge-completed') }}">
                                            {{ $vol->loan_status->label() }}
                                        </span>
                                    </div>
                                    <div class="opacity-75 mt-1 truncate">{{ $vol->edition }} &middot; {{ $vol->condition->label() }}</div>
                                    @if ($vol->counterparty_name)
                                        <div class="opacity-80 mt-0.5 truncate">{{ $vol->loan_status->value === 'lent' ? 'To: ' : 'From: ' }}{{ $vol->counterparty_name }}</div>
                                    @endif
                                    <div class="flex items-center justify-between mt-2 pt-1.5 border-t border-white/10">
                                        <span>{{ $vol->price !== null ? '$' . number_format((float) $vol->price, 2) : '—' }}</span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="editOpen = true" class="underline opacity-80 hover:opacity-100">Edit</button>
                                            <form action="{{ route('shelf.destroy', $vol) }}" method="POST" onsubmit="return confirm('Remove this volume?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-200 underline opacity-80 hover:opacity-100">Del</button>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- Edit Volume Modal --}}
                                    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45">
                                        <div @click.outside="editOpen = false" class="glass-strong w-full max-w-md p-6">
                                            <div class="flex items-center justify-between mb-4">
                                                <h3 class="text-base font-bold">Edit Vol. {{ $vol->volume_number }}</h3>
                                                <button type="button" @click="editOpen = false" class="glass-icon-btn" aria-label="Close">&times;</button>
                                            </div>
                                            <form action="{{ route('shelf.update', $vol) }}" method="POST" class="space-y-3 text-xs">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="title_id" value="{{ $vol->title_id }}">
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block opacity-75 mb-1">Volume #</label>
                                                        <input type="number" name="volume_number" value="{{ $vol->volume_number }}" min="1" required class="glass-input text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block opacity-75 mb-1">Edition</label>
                                                        <input type="text" name="edition" value="{{ $vol->edition }}" class="glass-input text-xs">
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block opacity-75 mb-1">Condition</label>
                                                        <select name="condition" class="glass-input text-xs">
                                                            @foreach (\App\Enums\VolumeCondition::cases() as $c)
                                                                <option value="{{ $c->value }}" @selected($vol->condition === $c)>{{ $c->label() }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block opacity-75 mb-1">Loan Status</label>
                                                        <select name="loan_status" class="glass-input text-xs">
                                                            @foreach (\App\Enums\LoanStatus::cases() as $ls)
                                                                <option value="{{ $ls->value }}" @selected($vol->loan_status === $ls)>{{ $ls->label() }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block opacity-75 mb-1">Price</label>
                                                        <input type="number" step="0.01" min="0" name="price" value="{{ $vol->price }}" class="glass-input text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block opacity-75 mb-1">Friend / Person</label>
                                                        <input type="text" name="counterparty_name" value="{{ $vol->counterparty_name }}" class="glass-input text-xs">
                                                    </div>
                                                </div>
                                                <div class="flex justify-end gap-2 pt-2">
                                                    <button type="button" @click="editOpen = false" class="glass-btn text-xs">Cancel</button>
                                                    <button type="submit" class="glass-btn-primary text-xs">Save</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if (! empty($group->missing_numbers))
                            <div class="mt-4 pt-3 border-t border-white/15 text-xs">
                                <span class="font-semibold opacity-80">Missing Volumes:</span>
                                <span class="opacity-75">{{ collect($group->missing_numbers)->take(25)->map(fn ($n) => "#{$n}")->implode(', ') }}{{ count($group->missing_numbers) > 25 ? ' +' . (count($group->missing_numbers) - 25) . ' more' : '' }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-6">{{ $series->links() }}</div>
        @endif

        {{-- Add Volume Modal --}}
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45">
            <div @click.outside="addOpen = false" class="glass-strong w-full max-w-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold">Add Physical Volume</h3>
                    <button type="button" @click="addOpen = false" class="glass-icon-btn" aria-label="Close">&times;</button>
                </div>

                <form action="{{ route('shelf.store') }}" method="POST" class="space-y-3.5 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Manga Series</label>
                        <select name="title_id" required class="glass-input text-sm">
                            <option value="">Choose series...</option>
                            @foreach ($mangaTitles as $mt)
                                <option value="{{ $mt->id }}">{{ $mt->title }} {{ $mt->volumes_total ? "({$mt->volumes_total} vols)" : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Volume #</label>
                            <input type="number" name="volume_number" min="1" required value="1" class="glass-input text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Edition</label>
                            <input type="text" name="edition" value="Standard" placeholder="Standard, Deluxe, Omnibus" class="glass-input text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Condition</label>
                            <select name="condition" class="glass-input text-sm">
                                @foreach (\App\Enums\VolumeCondition::cases() as $c)
                                    <option value="{{ $c->value }}" @selected($c === \App\Enums\VolumeCondition::NearMint)>{{ $c->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Loan Status</label>
                            <select name="loan_status" class="glass-input text-sm">
                                @foreach (\App\Enums\LoanStatus::cases() as $ls)
                                    <option value="{{ $ls->value }}">{{ $ls->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Purchase Date</label>
                            <input type="date" name="purchase_date" class="glass-input text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Price</label>
                            <input type="number" step="0.01" min="0" name="price" placeholder="12.99" class="glass-input text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Loan Person (optional)</label>
                            <input type="text" name="counterparty_name" placeholder="Friend's name" class="glass-input text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider opacity-75 mb-1">Loan Date</label>
                            <input type="date" name="loan_date" class="glass-input text-sm">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addOpen = false" class="glass-btn">Cancel</button>
                        <button type="submit" class="glass-btn-primary">Add to Shelf</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
