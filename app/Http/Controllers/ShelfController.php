<?php

namespace App\Http\Controllers;

use App\Enums\LoanStatus;
use App\Enums\MediaType;
use App\Http\Requests\PhysicalVolumeRequest;
use App\Models\PhysicalVolume;
use App\Models\Title;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ShelfController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = PhysicalVolume::query()
            ->forUser($user)
            ->with('title')
            ->orderBy('title_id')
            ->orderBy('volume_number');

        if ($loanStatus = $request->input('loan_status')) {
            if (in_array($loanStatus, LoanStatus::values(), true)) {
                $query->where('loan_status', $loanStatus);
            }
        }

        if ($q = trim((string) $request->input('q', ''))) {
            $query->whereHas('title', fn ($tq) => $tq->where('title', 'like', "%{$q}%"));
        }

        $volumes = $query->get();

        $totalOwned = $volumes->count();
        $totalSpend = (float) $volumes->sum('price');
        $lentCount = $volumes->where('loan_status', LoanStatus::Lent)->count();
        $borrowedCount = $volumes->where('loan_status', LoanStatus::Borrowed)->count();

        $seriesCollection = $volumes->groupBy('title_id')->map(function ($group) {
            /** @var Title|null $title */
            $title = $group->first()?->title;
            $ownedNumbers = $group->pluck('volume_number')->unique()->sort()->values()->all();
            $totalVols = $title?->volumes_total;
            $missingNumbers = [];

            if ($totalVols && $totalVols > 0) {
                for ($v = 1; $v <= $totalVols; $v++) {
                    if (! in_array($v, $ownedNumbers, true)) {
                        $missingNumbers[] = $v;
                    }
                }
            }

            $ownedUniqueCount = count($ownedNumbers);
            $completionPct = ($totalVols && $totalVols > 0)
                ? (int) min(100, round(($ownedUniqueCount / $totalVols) * 100))
                : 100;

            return (object) [
                'title' => $title,
                'volumes' => $group->values(),
                'owned_numbers' => $ownedNumbers,
                'owned_count' => $ownedUniqueCount,
                'total_volumes' => $totalVols,
                'missing_numbers' => $missingNumbers,
                'completion_pct' => $completionPct,
                'spend' => (float) $group->sum('price'),
            ];
        })->values();

        $page = max(1, (int) $request->input('page', 1));
        $perPage = 10;
        $series = new LengthAwarePaginator(
            $seriesCollection->forPage($page, $perPage)->values(),
            $seriesCollection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $mangaTitles = Title::query()
            ->whereIn('media_type', [MediaType::Manga->value, MediaType::Both->value])
            ->orderBy('title')
            ->get(['id', 'title', 'volumes_total']);

        return view('shelf.index', compact(
            'series',
            'totalOwned',
            'totalSpend',
            'lentCount',
            'borrowedCount',
            'mangaTitles'
        ));
    }

    public function store(PhysicalVolumeRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $user = $request->user();
        $edition = trim((string) ($request->input('edition') ?: 'Standard'));

        $exists = PhysicalVolume::query()
            ->forUser($user)
            ->where('title_id', $request->integer('title_id'))
            ->where('volume_number', $request->integer('volume_number'))
            ->where('edition', $edition)
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->withErrors(['volume_number' => "You already recorded Volume {$request->integer('volume_number')} ({$edition}) on your shelf."]);
        }

        $volume = PhysicalVolume::query()->create([
            'user_id' => $user->id,
            'title_id' => $request->integer('title_id'),
            'volume_number' => $request->integer('volume_number'),
            'edition' => $edition,
            'purchase_date' => $request->input('purchase_date'),
            'price' => $request->input('price'),
            'condition' => $request->input('condition'),
            'loan_status' => $request->input('loan_status'),
            'counterparty_name' => $request->input('counterparty_name'),
            'loan_date' => $request->input('loan_date'),
            'notes' => $request->input('notes'),
        ])->load('title');

        $activityLogger->log(
            $user,
            'shelf_volume_added',
            "Added {$volume->title?->title} Vol. {$volume->volume_number} ({$edition}) to physical shelf.",
            $volume
        );

        return back()->with('toast', ['type' => 'success', 'message' => "Added Vol. {$volume->volume_number} to your shelf."]);
    }

    public function update(PhysicalVolumeRequest $request, PhysicalVolume $physicalVolume, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('update', $physicalVolume);
        $edition = trim((string) ($request->input('edition') ?: 'Standard'));

        $duplicate = PhysicalVolume::query()
            ->forUser($request->user())
            ->where('id', '!=', $physicalVolume->id)
            ->where('title_id', $request->integer('title_id'))
            ->where('volume_number', $request->integer('volume_number'))
            ->where('edition', $edition)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['volume_number' => "Another entry for Vol. {$request->integer('volume_number')} ({$edition}) already exists."]);
        }

        $physicalVolume->update([
            'title_id' => $request->integer('title_id'),
            'volume_number' => $request->integer('volume_number'),
            'edition' => $edition,
            'purchase_date' => $request->input('purchase_date'),
            'price' => $request->input('price'),
            'condition' => $request->input('condition'),
            'loan_status' => $request->input('loan_status'),
            'counterparty_name' => $request->input('counterparty_name'),
            'loan_date' => $request->input('loan_date'),
            'notes' => $request->input('notes'),
        ]);

        $activityLogger->log($request->user(), 'shelf_volume_updated', "Updated physical shelf volume #{$physicalVolume->volume_number}.", $physicalVolume);

        return back()->with('toast', ['type' => 'success', 'message' => 'Volume details updated.']);
    }

    public function destroy(Request $request, PhysicalVolume $physicalVolume, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('delete', $physicalVolume);
        $volNum = $physicalVolume->volume_number;
        $physicalVolume->delete();

        $activityLogger->log($request->user(), 'shelf_volume_deleted', "Removed Vol. {$volNum} from physical shelf.");

        return back()->with('toast', ['type' => 'info', 'message' => "Volume {$volNum} removed from shelf."]);
    }
}
