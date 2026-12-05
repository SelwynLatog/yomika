<?php

namespace Tests\Feature;

use App\Enums\JournalKind;
use App\Models\JournalEntry;
use App\Models\Title;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowTest extends TestCase
{
    use RefreshDatabase;

    private User $reader;

    private User $critic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->reader = User::factory()->create(['username' => 'reader']);
        $this->critic = User::factory()->create(['username' => 'critic', 'name' => 'The Critic']);
    }

    public function test_a_member_can_follow_and_unfollow_someone(): void
    {
        $this->actingAs($this->reader)->post(route('users.follow', $this->critic))->assertRedirect();
        $this->actingAs($this->reader)->post(route('users.follow', $this->critic));

        $this->assertTrue($this->reader->isFollowing($this->critic));
        $this->assertSame(1, $this->critic->followers()->count());
        $this->assertSame(1, $this->critic->notifications()->count(), 'following twice notifies once');

        $this->actingAs($this->reader)->delete(route('users.unfollow', $this->critic))->assertRedirect();

        $this->assertFalse($this->reader->fresh()->isFollowing($this->critic));
    }

    public function test_members_cannot_follow_themselves_or_suspended_accounts(): void
    {
        $this->actingAs($this->reader)->post(route('users.follow', $this->reader))->assertForbidden();

        $this->critic->update(['is_suspended' => true]);
        $this->actingAs($this->reader)->post(route('users.follow', $this->critic))->assertNotFound();

        $this->assertSame(0, $this->reader->following()->count());
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->post(route('users.follow', $this->critic))->assertRedirect(route('login'));
    }

    public function test_profile_shows_follow_counts_and_the_right_button(): void
    {
        $this->reader->following()->attach($this->critic);

        $this->actingAs($this->reader)->get(route('users.show', $this->critic))
            ->assertOk()
            ->assertSee('Unfollow')
            ->assertViewHas('user', fn (User $user) => $user->followers_count === 1 && $user->following_count === 0);

        $this->actingAs($this->reader)->get(route('users.show', $this->reader))
            ->assertSee('The Critic')
            ->assertDontSee('>Follow<', false);
    }

    public function test_community_reviews_can_be_narrowed_to_people_you_follow(): void
    {
        $title = Title::query()->where('slug', 'monster')->firstOrFail();
        foreach ([[$this->critic, 'Followed verdict'], [User::factory()->create(), 'Stranger verdict']] as [$author, $heading]) {
            JournalEntry::query()->create([
                'user_id' => $author->id, 'title_id' => $title->id, 'kind' => JournalKind::Review,
                'heading' => $heading, 'body' => 'Thoughts.', 'rating' => 8, 'is_public' => true, 'entry_date' => today(),
            ]);
        }
        $this->reader->following()->attach($this->critic);

        $this->actingAs($this->reader)->get(route('reviews.public', ['following' => 1]))
            ->assertSee('Followed verdict')
            ->assertDontSee('Stranger verdict');
    }
}
