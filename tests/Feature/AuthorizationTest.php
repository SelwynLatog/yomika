<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\VolumeCondition;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\Setting;
use App\Models\Title;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Owner-scoped records must be unreachable for every other signed-in user.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $intruder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::query()->where('username', 'selwatch')->firstOrFail();
        $this->intruder = User::factory()->create();
    }

    public function test_library_entries_cannot_be_changed_by_another_user(): void
    {
        $entry = LibraryEntry::query()->forUser($this->owner)->firstOrFail();
        $this->actingAs($this->intruder);

        $this->patch(route('library.update', $entry), ['status' => 'dropped'])->assertForbidden();
        $this->post(route('library.favorite', $entry))->assertForbidden();
        $this->post(route('library.progress', $entry), ['metric' => 'episodes', 'delta' => 1])->assertForbidden();
        $this->post(route('backlog.start', $entry))->assertForbidden();
        $this->delete(route('library.destroy', $entry))->assertForbidden();

        $this->assertModelExists($entry);
    }

    public function test_journal_entries_cannot_be_edited_or_deleted_by_another_user(): void
    {
        $journal = JournalEntry::query()->where('user_id', $this->owner->id)->firstOrFail();
        $this->actingAs($this->intruder);

        $this->get(route('journal.edit', $journal))->assertForbidden();
        $this->put(route('journal.update', $journal), [
            'kind' => $journal->kind->value, 'heading' => 'Hijacked', 'body' => 'x', 'entry_date' => '2026-01-01',
        ])->assertForbidden();
        $this->delete(route('journal.destroy', $journal))->assertForbidden();

        $this->assertNotSame('Hijacked', $journal->fresh()->heading);
    }

    public function test_shelf_volumes_cannot_be_changed_by_another_user(): void
    {
        $volume = PhysicalVolume::query()->create([
            'user_id' => $this->owner->id, 'title_id' => Title::query()->value('id'), 'volume_number' => 1,
            'edition' => 'Standard', 'condition' => VolumeCondition::Mint, 'loan_status' => LoanStatus::Owned,
        ]);
        $this->actingAs($this->intruder);

        $this->put(route('shelf.update', $volume), [
            'title_id' => $volume->title_id, 'volume_number' => 1, 'condition' => VolumeCondition::Poor->value, 'loan_status' => LoanStatus::Owned->value,
        ])->assertForbidden();
        $this->delete(route('shelf.destroy', $volume))->assertForbidden();

        $this->assertModelExists($volume);
    }

    public function test_collections_cannot_be_changed_or_read_privately_by_another_user(): void
    {
        $collection = Collection::query()->forUser($this->owner)->firstOrFail();
        $collection->update(['is_public' => false]);
        $titleId = Title::query()->value('id');
        $this->actingAs($this->intruder);

        $this->get(route('collections.show', $collection))->assertForbidden();
        $this->get(route('collections.edit', $collection))->assertForbidden();
        $this->put(route('collections.update', $collection), ['name' => 'Hijacked'])->assertForbidden();
        $this->post(route('collections.titles.add', $collection), ['title_id' => $titleId])->assertForbidden();
        $this->post(route('collections.reorder', $collection), ['title_ids' => [$titleId]])->assertForbidden();
        $this->delete(route('collections.destroy', $collection))->assertForbidden();

        $this->assertModelExists($collection);
    }

    public function test_private_content_cannot_be_reported_by_someone_who_cannot_see_it(): void
    {
        $journal = JournalEntry::query()->where('user_id', $this->owner->id)->where('is_public', false)->firstOrFail();

        $this->actingAs($this->intruder)
            ->post(route('reports.store'), ['reportable_type' => 'journal_entry', 'reportable_id' => $journal->id, 'reason' => 'Looks like spam'])
            ->assertForbidden();
    }

    public function test_registration_is_refused_while_closed(): void
    {
        Setting::setValue('registration_open', false);

        $this->post(route('register.store'), [
            'name' => 'New Person', 'username' => 'newperson', 'email' => 'new@example.test',
            'password' => 'long-enough-password', 'password_confirmation' => 'long-enough-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['username' => 'newperson']);
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['login' => 'selwatch', 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['login' => 'selwatch', 'password' => '1234'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }
}
