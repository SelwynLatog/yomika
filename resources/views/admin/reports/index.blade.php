@extends('layouts.app')

@section('title', 'Admin Reports')

@section('content')
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-4">Moderation Queue</h1>
    @include('admin._nav')

    @php
        $tabs = [
            ['key' => 'open', 'label' => 'Open', 'href' => route('admin.reports.index', ['status' => 'open'])],
            ['key' => 'resolved', 'label' => 'Resolved', 'href' => route('admin.reports.index', ['status' => 'resolved'])],
            ['key' => 'dismissed', 'label' => 'Dismissed', 'href' => route('admin.reports.index', ['status' => 'dismissed'])],
            ['key' => 'all', 'label' => 'All', 'href' => route('admin.reports.index', ['status' => 'all'])],
        ];
    @endphp
    <x-tabs :tabs="$tabs" :active="$status" class="mb-6" />

    @if ($reports->isEmpty())
        <x-empty-state title="Queue is empty" description="No reports matching this status." />
    @else
        <div class="space-y-4">
            @foreach ($reports as $report)
                <div class="glass-card p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="glass-badge {{ $report->status->value === 'open' ? 'badge-on-hold' : ($report->status->value === 'resolved' ? 'badge-completed' : 'badge-plan') }}">
                                {{ $report->status->label() }}
                            </span>
                            <span class="font-bold">Report #{{ $report->id }}</span>
                            <span class="opacity-75">by {{ '@' . $report->reporter->username }} &middot; {{ $report->created_at?->diffForHumans() }}</span>
                        </div>
                        <span class="opacity-75">{{ class_basename($report->reportable_type) }} #{{ $report->reportable_id }}</span>
                    </div>

                    <p class="text-sm">{{ $report->reason }}</p>

                    @if ($report->reportable)
                        <div class="p-3 rounded-xl bg-white/10 text-xs opacity-85">
                            @if ($report->reportable instanceof \App\Models\JournalEntry)
                                <strong>Review/Note:</strong> {{ $report->reportable->heading }} — {{ Str::limit($report->reportable->body, 160) }}
                            @elseif ($report->reportable instanceof \App\Models\Collection)
                                <strong>Collection:</strong> {{ $report->reportable->name }}
                            @elseif ($report->reportable instanceof \App\Models\Title)
                                <strong>Title:</strong> {{ $report->reportable->title }}
                            @endif
                        </div>
                    @endif

                    @if ($report->status === \App\Enums\ReportStatus::Open)
                        <form action="{{ route('admin.reports.resolve', $report) }}" method="POST" class="flex flex-wrap items-center gap-3 pt-2 border-t border-white/15 text-xs">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="resolution_note" placeholder="Optional moderator note..." class="glass-input flex-1 min-w-[200px] !py-1.5 text-xs">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="remove_content" value="1">
                                <span>Hide / remove target content</span>
                            </label>
                            <button type="submit" name="status" value="resolved" class="glass-btn-primary !py-1.5 text-xs">Resolve</button>
                            <button type="submit" name="status" value="dismissed" class="glass-btn !py-1.5 text-xs">Dismiss</button>
                        </form>
                    @else
                        <div class="text-xs opacity-75">
                            Handled by {{ $report->resolver?->username ?? 'Admin' }} {{ $report->resolved_at?->diffForHumans() }}
                            @if ($report->resolution_note)
                                &middot; Note: {{ $report->resolution_note }}
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $reports->links() }}</div>
    @endif
@endsection
