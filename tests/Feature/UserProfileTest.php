<?php

namespace Tests\Feature;

use App\Enums\JournalKind;
use App\Enums\LibraryStatus;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\Title;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->member = User::factory()->create(['username' => 'mika_reads', 'name' => 'Mika Tanaka']);
        $title = Title::query()->where('slug', 'monster')->firstOrFail();

        LibraryEntry::query()->create([
            'user_id' => $this->member->id, 'title_id' => $title->id, 'status' => LibraryStatus::Completed,
            'episodes_watched' => 74, 'rating' => 9, 'is_favorite' => true,
        ]);
        JournalEntry::query()->create([
            'user_id' => $this->member->id, 'title_id' => $title->id, 'kind' => JournalKind::Review,
            'heading' => 'A public verdict', 'body' => 'Loved it.', 'rating' => 9, 'is_public' => true, 'entry_date' => today(),
        ]);
        JournalEntry::query()->create([
            'user_id' => $this->member->id, 'title_id' => $title->id, 'kind' => JournalKind::Journal,
            'heading' => 'A private note', 'body' => 'Just for me.', 'is_public' => false, 'entry_date' => today(),
        ]);
        Collection::query()->create(['user_id' => $this->member->id, 'name' => 'Shared picks', 'slug' => 'shared-picks', 'is_public' => true]);
        Collection::query()->create(['user_id' => $this->member->id, 'name' => 'Secret list', 'slug' => 'secret-list', 'is_public' => false]);
    }

    public function test_anyone_can_view_a_members_profile_with_only_their_public_content(): void
    {
        $this->get(route('users.show', $this->member))
            ->assertOk()
            ->assertSee('Mika Tanaka')
            ->assertSee('Monster')
            ->assertSee('74')
            ->assertSee('A public verdict')
            ->assertSee('Shared picks')
            ->assertDontSee('A private note')
            ->assertDontSee('Secret list')
            ->assertDontSee('Edit Profile');
    }

    public function test_own_profile_offers_editing_and_profile_shortcut_redirects_there(): void
    {
        $this->actingAs($this->member)->get(route('profile.show'))
            ->assertRedirect(route('users.show', $this->member));

        $this->actingAs($this->member)->get(route('users.show', $this->member))->assertSee('Edit Profile');
    }

    public function test_suspended_members_have_no_public_profile(): void
    {
        $this->member->update(['is_suspended' => true]);

        $this->get(route('users.show', $this->member))->assertNotFound();
    }

    public function test_review_authors_link_to_their_profiles(): void
    {
        $this->get(route('reviews.public'))->assertSee(route('users.show', $this->member), false);
    }
}
