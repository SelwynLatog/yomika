<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\Report;
use App\Models\Title;
use App\Notifications\YomikaNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', ReportStatus::Open->value);

        $query = Report::query()
            ->with(['reporter', 'resolver', 'reportable']);

        if ($status !== 'all' && in_array($status, ReportStatus::values(), true)) {
            $query->where('status', $status);
        }

        $reports = $query->latest()->paginate(20)->withQueryString();

        return view('admin.reports.index', compact('reports', 'status'));
    }

    public function resolve(Request $request, Report $report, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([ReportStatus::Resolved->value, ReportStatus::Dismissed->value])],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
            'remove_content' => ['nullable', 'boolean'],
        ]);

        $newStatus = ReportStatus::from($validated['status']);

        DB::transaction(function () use ($request, $report, $newStatus, $validated, $activityLogger) {
            $report->loadMissing(['reportable', 'reporter']);

            if ($request->boolean('remove_content') && $report->reportable) {
                $target = $report->reportable;
                if ($target instanceof JournalEntry) {
                    $target->delete();
                } elseif ($target instanceof Collection) {
                    $target->update(['is_public' => false]);
                } elseif ($target instanceof Title) {
                    $target->delete();
                }
            }

            $report->update([
                'status' => $newStatus,
                'resolved_by' => $request->user()->id,
                'resolved_at' => now(),
                'resolution_note' => $validated['resolution_note'] ?? null,
            ]);

            $activityLogger->log(
                $request->user(),
                'admin_report_' . $newStatus->value,
                "Marked report #{$report->id} as {$newStatus->label()}.",
                $report
            );

            if ($report->reporter && $report->reporter->wantsNotification('reports')) {
                $report->reporter->notify(new YomikaNotification(
                    title: 'Report Updated',
                    message: "Your report #{$report->id} was marked {$newStatus->label()}.",
                    category: 'reports',
                    actionUrl: route('notifications.index'),
                ));
            }
        });

        return back()->with('toast', ['type' => 'success', 'message' => "Report #{$report->id} marked {$newStatus->label()}."]);
    }
}
