<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\ProgressMetric;
use App\Enums\VolumeCondition;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\ProgressLog;
use App\Models\Title;
use App\Models\User;
use App\Services\StatsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Pages stay correct and bounded as a user's history and the catalog grow.
 */
class DataScaleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::query()->where('username', 'selwatch')->firstOrFail();
        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
    }

    public function test_library_renders_each_entry_once_in_the_chosen_view(): void
    {
        foreach (['grid', 'list'] as $view) {
            $response = $this->actingAs($this->user)->get(route('library.index', ['view' => $view]))->assertOk();
            $shown = $response->viewData('entries')->count();
            $this->assertSame($shown, substr_count($response->getContent(), 'x-data="progressWidget({'), "{$view} view renders entries more than once");
        }

        // The last choice is remembered without the parameter.
        $this->actingAs($this->user)->get(route('library.index'))->assertSee('data-library-view="list"', false);
    }

    public function test_archived_titles_can_be_restored_and_do_not_inflate_library_counts(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)->with('title')->firstOrFail();
        $before = LibraryEntry::query()->forUser($this->user)->count();
        $entry->title->delete();

        $this->actingAs($this->user)->get(route('library.index'))
            ->assertViewHas('totalCount', $before - 1);

        $this->actingAs($this->admin)->get(route('admin.titles.index', ['archived' => 1]))
            ->assertOk()->assertSee(e($entry->title->title), false);

        $this->actingAs($this->admin)->post(route('admin.titles.restore', $entry->title_id))->assertRedirect();
        $this->assertNotSoftDeleted($entry->title);
    }

    public function test_title_page_shows_only_recent_progress_history(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)->with('title')->firstOrFail();
        foreach (range(1, 40) as $i) {
            ProgressLog::query()->create([
                'user_id' => $this->user->id, 'library_entry_id' => $entry->id, 'metric' => ProgressMetric::Episodes,
                'from_value' => $i, 'to_value' => $i + 1, 'logged_at' => now()->subMinutes(100 - $i),
            ]);
        }

        $this->actingAs($this->user)->get(route('catalog.show', $entry->title->slug))
            ->assertViewHas('userEntry', fn (LibraryEntry $e) => $e->progressLogs->count() === 20)
            ->assertSee(route('progress.history'), false);
    }

    public function test_yearbook_counts_only_the_requested_year_and_lists_every_year_since_the_first(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)->firstOrFail();
        ProgressLog::query()->create([
            'user_id' => $this->user->id, 'library_entry_id' => $entry->id, 'metric' => ProgressMetric::Chapters,
            'from_value' => 0, 'to_value' => 7, 'logged_at' => '2019-03-04 10:00:00',
        ]);

        $recap = app(StatsService::class)->yearbook($this->user, 2019);

        $this->assertSame(7, $recap['chapters_logged']);
        $this->assertTrue($recap['has_data']);
        $this->assertContains(2019, $recap['available_years']);
        $this->assertContains((int) now()->year, $recap['available_years']);
    }

    public function test_shelf_filters_do_not_turn_owned_volumes_into_missing_ones(): void
    {
        $manga = Title::query()->where('slug', 'kokou-no-hito')->firstOrFail();
        $manga->update(['volumes_total' => 2]);
        foreach ([1 => LoanStatus::Owned, 2 => LoanStatus::Lent] as $number => $status) {
            PhysicalVolume::query()->create([
                'user_id' => $this->user->id, 'title_id' => $manga->id, 'volume_number' => $number,
                'edition' => 'Standard', 'condition' => VolumeCondition::Mint, 'loan_status' => $status,
            ]);
        }

        $this->actingAs($this->user)->get(route('shelf.index', ['loan_status' => LoanStatus::Lent->value]))
            ->assertViewHas('series', fn ($series) => $series->first()->missing_numbers === [] && $series->first()->volumes->count() === 1);
    }

    /** Off-screen images load lazily; only the page's lead cover is eager. */
    public function test_images_are_lazy_unless_marked_as_the_lead_image(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (str_starts_with($file->getRelativePathname(), 'vendor')) {
                continue;
            }
            preg_match_all('/<img\b(?:[^>"]|"[^"]*")*>/', $file->getContents(), $images);
            foreach ($images[0] as $img) {
                $this->assertMatchesRegularExpression('/loading="(lazy|eager)"/', $img, $file->getRelativePathname());
            }
        }
    }
}
