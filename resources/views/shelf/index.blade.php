@extends('layouts.app')

@section('title', 'Physical Shelf')

@section('content')
    <x-section-nav section="library" />

    <div x-data="{
        addOpen: @js($errors->any() && old('volume_number') !== null && ! old('_method')),
        editOpen: false,
        editing: {},
        edit(volume) { this.editing = volume; this.editOpen = true; }
    }">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl">Physical Manga Shelf</h1>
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
            <form action="{{ route('shelf.index') }}" method="GET" data-auto-submit class="glass-card p-4 mb-6 flex flex-wrap items-center gap-3">
                <input type="search" aria-label="Search" name="q" value="{{ request('q') }}" placeholder="Filter by series..." class="glass-input flex-1 min-w-[200px] text-sm">
                <select aria-label="Loan status" name="loan_status" class="glass-input w-48 text-sm">
                    <option value="">All Loan Statuses</option>
                    @foreach (\App\Enums\LoanStatus::cases() as $ls)
                        <option value="{{ $ls->value }}" @selected(request('loan_status') === $ls->value)>{{ $ls->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="glass-btn-primary text-xs">Apply</button>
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
                                        <img loading="lazy" decoding="async" src="{{ $t->cover_url }}" alt="{{ $t->title }}" class="w-14 h-20 object-cover rounded-xl border border-white/25 shadow-sm">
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
                                @php
                                    $editPayload = [
                                        'url' => route('shelf.update', $vol),
                                        'deleteUrl' => route('shelf.destroy', $vol),
                                        'title_id' => $vol->title_id,
                                        'volume_number' => $vol->volume_number,
                                        'edition' => $vol->edition,
                                        'condition' => $vol->condition->value,
                                        'loan_status' => $vol->loan_status->value,
                                        'price' => $vol->price,
                                        'purchase_date' => $vol->purchase_date?->format('Y-m-d'),
                                        'counterparty_name' => $vol->counterparty_name,
                                        'loan_date' => $vol->loan_date?->format('Y-m-d'),
                                    ];
                                @endphp
                                <div class="p-3 rounded-2xl bg-white/10 border border-white/20 flex flex-col justify-between text-xs">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-extrabold text-sm">Vol. {{ $vol->volume_number }}</span>
                                        <span class="glass-badge !text-xs {{ $vol->loan_status->value === 'lent' ? 'badge-on-hold' : ($vol->loan_status->value === 'borrowed' ? 'badge-reading' : 'badge-completed') }}">
                                            {{ $vol->loan_status->label() }}
                                        </span>
                                    </div>
                                    <div class="opacity-75 mt-1 truncate">{{ $vol->edition }} &middot; {{ $vol->condition->label() }}</div>
                                    @if ($vol->counterparty_name)
                                        <div class="opacity-80 mt-0.5 truncate">{{ $vol->loan_status->value === 'lent' ? 'To: ' : 'From: ' }}{{ $vol->counterparty_name }}</div>
                                    @endif
                                    <div class="flex items-center justify-between mt-2 pt-1.5 border-t border-white/10">
                                        <span>{{ $vol->price !== null ? '$' . number_format((float) $vol->price, 2) : '—' }}</span>
                                        <button type="button" @click="edit(@js($editPayload))" class="underline opacity-80 hover:opacity-100">Edit</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if (! empty($group->missing_numbers) && $t)
                            <form action="{{ route('shelf.store') }}" method="POST" class="mt-4 pt-3 border-t border-white/15 text-xs flex flex-wrap items-center justify-between gap-3">
                                @csrf
                                <input type="hidden" name="title_id" value="{{ $t->id }}">
                                <input type="hidden" name="volume_number" value="{{ min($group->missing_numbers) }}">
                                <input type="hidden" name="volume_to" value="{{ max($group->missing_numbers) }}">
                                <input type="hidden" name="condition" value="{{ \App\Enums\VolumeCondition::NearMint->value }}">
                                <input type="hidden" name="loan_status" value="{{ \App\Enums\LoanStatus::Owned->value }}">
                                <div class="min-w-0">
                                    <span class="font-semibold opacity-80">Missing:</span>
                                    <span class="opacity-75">{{ collect($group->missing_numbers)->take(25)->map(fn ($n) => "#{$n}")->implode(', ') }}{{ count($group->missing_numbers) > 25 ? ' +' . (count($group->missing_numbers) - 25) . ' more' : '' }}</span>
                                </div>
                                <button type="submit" class="glass-btn !py-1 !px-3 text-xs">Mark all {{ count($group->missing_numbers) }} as owned</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-6">{{ $series->links() }}</div>
        @endif

        {{-- Add Volume Modal --}}
        <x-modal show="addOpen" title="Add Physical Volume" max-width="max-w-lg">
            <form action="{{ route('shelf.store') }}" method="POST" class="space-y-3.5 text-sm">
                @csrf
                <div>
                    <label for="shelf-title-id" class="field-label">Manga Series</label>
                    <x-title-picker id="shelf-title-id" media="manga" placeholder="Search a manga series..." class="text-sm" />
                    <x-field-error name="title_id" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="shelf-volume-number" class="field-label">From Volume #</label>
                        <input id="shelf-volume-number" type="number" name="volume_number" min="1" required value="{{ old('volume_number', 1) }}" class="glass-input text-sm">
                        <x-field-error name="volume_number" />
                    </div>
                    <div>
                        <label for="shelf-volume-to" class="field-label">To Volume # (optional)</label>
                        <input id="shelf-volume-to" type="number" name="volume_to" min="1" value="{{ old('volume_to') }}" placeholder="Same volume" class="glass-input text-sm">
                        <x-field-error name="volume_to" />
                    </div>
                </div>

                <div>
                    <label for="shelf-edition" class="field-label">Edition</label>
                    <input id="shelf-edition" type="text" name="edition" value="{{ old('edition', 'Standard') }}" placeholder="Standard, Deluxe, Omnibus" class="glass-input text-sm">
                    <x-field-error name="edition" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="shelf-condition" class="field-label">Condition</label>
                        <select id="shelf-condition" name="condition" class="glass-input text-sm">
                            @foreach (\App\Enums\VolumeCondition::cases() as $c)
                                <option value="{{ $c->value }}" @selected($c === \App\Enums\VolumeCondition::NearMint)>{{ $c->label() }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="condition" />
                    </div>
                    <div>
                        <label for="shelf-loan-status" class="field-label">Loan Status</label>
                        <select id="shelf-loan-status" name="loan_status" class="glass-input text-sm">
                            @foreach (\App\Enums\LoanStatus::cases() as $ls)
                                <option value="{{ $ls->value }}">{{ $ls->label() }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="loan_status" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="shelf-purchase-date" class="field-label">Purchase Date</label>
                        <input id="shelf-purchase-date" type="date" name="purchase_date" class="glass-input text-sm">
                        <x-field-error name="purchase_date" />
                    </div>
                    <div>
                        <label for="shelf-price" class="field-label">Price</label>
                        <input id="shelf-price" type="number" step="0.01" min="0" name="price" placeholder="12.99" class="glass-input text-sm">
                        <x-field-error name="price" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="shelf-counterparty-name" class="field-label">Loan Person (optional)</label>
                        <input id="shelf-counterparty-name" type="text" name="counterparty_name" placeholder="Friend's name" class="glass-input text-sm">
                        <x-field-error name="counterparty_name" />
                    </div>
                    <div>
                        <label for="shelf-loan-date" class="field-label">Loan Date</label>
                        <input id="shelf-loan-date" type="date" name="loan_date" class="glass-input text-sm">
                        <x-field-error name="loan_date" />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addOpen = false" class="glass-btn">Cancel</button>
                    <button type="submit" class="glass-btn-primary">Add to Shelf</button>
                </div>
            </form>
        </x-modal>

        {{-- Edit Volume Modal (one shared dialog, filled from the tile that opened it) --}}
        <x-modal show="editOpen" title-expr="'Edit Vol. ' + editing.volume_number" max-width="max-w-lg">
            <form :action="editing.url" method="POST" class="space-y-3.5 text-sm">
                @csrf
                @method('PUT')
                <input type="hidden" name="title_id" :value="editing.title_id">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-volume-number" class="field-label">Volume #</label>
                        <input id="edit-volume-number" type="number" name="volume_number" x-model="editing.volume_number" min="1" required class="glass-input text-sm">
                    </div>
                    <div>
                        <label for="edit-edition" class="field-label">Edition</label>
                        <input id="edit-edition" type="text" name="edition" x-model="editing.edition" class="glass-input text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-condition" class="field-label">Condition</label>
                        <select id="edit-condition" name="condition" x-model="editing.condition" class="glass-input text-sm">
                            @foreach (\App\Enums\VolumeCondition::cases() as $c)
                                <option value="{{ $c->value }}">{{ $c->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit-loan-status" class="field-label">Loan Status</label>
                        <select id="edit-loan-status" name="loan_status" x-model="editing.loan_status" class="glass-input text-sm">
                            @foreach (\App\Enums\LoanStatus::cases() as $ls)
                                <option value="{{ $ls->value }}">{{ $ls->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-purchase-date" class="field-label">Purchase Date</label>
                        <input id="edit-purchase-date" type="date" name="purchase_date" x-model="editing.purchase_date" class="glass-input text-sm">
                    </div>
                    <div>
                        <label for="edit-price" class="field-label">Price</label>
                        <input id="edit-price" type="number" step="0.01" min="0" name="price" x-model="editing.price" class="glass-input text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-counterparty-name" class="field-label">Loan Person (optional)</label>
                        <input id="edit-counterparty-name" type="text" name="counterparty_name" x-model="editing.counterparty_name" class="glass-input text-sm">
                    </div>
                    <div>
                        <label for="edit-loan-date" class="field-label">Loan Date</label>
                        <input id="edit-loan-date" type="date" name="loan_date" x-model="editing.loan_date" class="glass-input text-sm">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editOpen = false" class="glass-btn">Cancel</button>
                    <button type="submit" class="glass-btn-primary">Save</button>
                </div>
            </form>

            <form :action="editing.deleteUrl" method="POST" class="mt-4 pt-4 border-t border-white/15">
                @csrf
                @method('DELETE')
                <button type="submit" class="glass-btn text-xs text-rose-200 hover:bg-rose-500/25">Remove this volume from the shelf</button>
            </form>
        </x-modal>
    </div>
@endsection
