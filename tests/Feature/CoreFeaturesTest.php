<?php

namespace Tests\Feature;

use App\Enums\JournalKind;
use App\Enums\LoanStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\VolumeCondition;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\Report;
use App\Models\Title;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_removing_library_entry_preserves_journal_entries_and_collections(): void
    {
        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();
        $title = Title::query()->where('slug', 'monster')->firstOrFail();

        $entry = LibraryEntry::query()->forUser($selwatch)->where('title_id', $title->id)->firstOrFail();
        $this->assertDatabaseHas('progress_logs', ['library_entry_id' => $entry->id]);
        $this->assertTrue(JournalEntry::query()->forUser($selwatch)->where('title_id', $title->id)->exists());
        $this->assertTrue(Collection::query()->forUser($selwatch)->whereHas('titles', fn ($q) => $q->where('titles.id', $title->id))->exists());

        $this->actingAs($selwatch)
            ->delete(route('library.destroy', $entry))
            ->assertRedirect(route('library.index'));

        $this->assertDatabaseMissing('library_entries', ['id' => $entry->id]);
        $this->assertDatabaseMissing('progress_logs', ['library_entry_id' => $entry->id]);
        $this->assertTrue(JournalEntry::query()->forUser($selwatch)->where('title_id', $title->id)->exists());
        $this->assertTrue(Collection::query()->forUser($selwatch)->whereHas('titles', fn ($q) => $q->where('titles.id', $title->id))->exists());
    }

    public function test_journal_non_review_cannot_be_public_and_admin_can_resolve_report(): void
    {
        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($selwatch)->post(route('journal.store'), [
            'kind' => JournalKind::Journal->value,
            'heading' => 'Private Reflection',
            'body' => 'Should stay private even if is_public is checked.',
            'is_public' => '1',
            'entry_date' => '2026-11-29',
        ])->assertRedirect(route('journal.index'));

        $created = JournalEntry::query()->where('heading', 'Private Reflection')->firstOrFail();
        $this->assertFalse($created->is_public);

        $publicReview = JournalEntry::query()->publicReviews()->firstOrFail();

        $this->actingAs($admin)->post(route('reports.store'), [
            'reportable_type' => 'journal_entry',
            'reportable_id' => $publicReview->id,
            'reason' => 'Testing moderation workflow.',
        ])->assertRedirect();

        $report = Report::query()->latest('id')->firstOrFail();
        $this->assertSame(ReportStatus::Open, $report->status);

        $this->actingAs($admin)->patch(route('admin.reports.resolve', $report), [
            'status' => ReportStatus::Resolved->value,
            'resolution_note' => 'Reviewed and handled.',
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame(ReportStatus::Resolved, $report->status);
    }

    public function test_primary_admin_cannot_be_demoted_suspended_or_deleted(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $otherAdmin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($otherAdmin)
            ->patch(route('admin.users.role', $admin), ['role' => UserRole::User->value])
            ->assertRedirect();

        $this->actingAs($otherAdmin)
            ->post(route('admin.users.suspend', $admin))
            ->assertRedirect();

        $this->actingAs($otherAdmin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect();

        $admin->refresh();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertFalse($admin->is_suspended);
    }

    public function test_physical_shelf_crud_and_collection_reorder(): void
    {
        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();
        $manga = Title::query()->where('slug', 'kokou-no-hito')->firstOrFail();

        $this->actingAs($selwatch)->post(route('shelf.store'), [
            'title_id' => $manga->id,
            'volume_number' => 1,
            'edition' => 'Standard',
            'price' => '12.99',
            'condition' => VolumeCondition::Mint->value,
            'loan_status' => LoanStatus::Owned->value,
        ])->assertRedirect();

        $this->assertSame(1, PhysicalVolume::query()->forUser($selwatch)->count());

        $collection = Collection::query()->forUser($selwatch)->where('slug', 'best-manga-ive-read')->firstOrFail();
        $reversedIds = $collection->titles()->pluck('titles.id')->reverse()->values()->all();

        $this->actingAs($selwatch)
            ->postJson(route('collections.reorder', $collection), ['title_ids' => $reversedIds])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_backlog_surprise_returns_valid_filtered_json(): void
    {
        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();

        $this->actingAs($selwatch)
            ->getJson(route('backlog.surprise', ['tab' => 'plan_to_watch', 'priority' => 'high']))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('title', 'Dandadan');
    }

    public function test_catalog_suggest_returns_matching_titles_with_posters(): void
    {
        $this->getJson(route('catalog.suggest', ['q' => 'vin']))
            ->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonFragment(['title' => 'Vinland Saga']);
    }
}
