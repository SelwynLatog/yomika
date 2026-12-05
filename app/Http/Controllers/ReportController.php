<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Requests\ReportRequest;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\Report;
use App\Models\Title;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function store(ReportRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();

        $modelClass = match ($request->string('reportable_type')->value()) {
            'journal_entry' => JournalEntry::class,
            'collection' => Collection::class,
            'title' => Title::class,
        };

        $subject = $modelClass::query()->findOrFail($request->integer('reportable_id'));

        if (! $subject instanceof Title) {
            $this->authorize('view', $subject);
        }

        if (isset($subject->user_id) && (int) $subject->user_id === (int) $user->id) {
            return back()->with('toast', ['type' => 'error', 'message' => 'You cannot report your own content.']);
        }

        $report = Report::query()->create([
            'reporter_id' => $user->id,
            'reportable_type' => $subject->getMorphClass(),
            'reportable_id' => $subject->getKey(),
            'reason' => $request->string('reason')->trim()->value(),
            'status' => ReportStatus::Open,
        ]);

        $activityLogger->log($user, 'report_submitted', 'Submitted a content report.', $report);

        return back()->with('toast', ['type' => 'success', 'message' => 'Report submitted for moderator review.']);
    }
}
