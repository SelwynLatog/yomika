<?php

namespace Tests\Feature;

use App\Enums\LibraryStatus;
use App\Enums\PriorityLevel;
use App\Models\Collection;
use App\Models\LibraryEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReliabilityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::query()->where('username', 'selwatch')->firstOrFail();
    }

    public function test_adding_a_title_already_in_the_library_keeps_the_existing_entry(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)
            ->where('status', LibraryStatus::Completed)->whereNotNull('completed_on')->firstOrFail();
        $entry->update(['priority' => PriorityLevel::High]);
        $before = $entry->fresh()->only(['status', 'completed_on', 'started_on', 'priority']);

        $this->actingAs($this->user)
            ->post(route('library.store'), ['title_id' => $entry->title_id, 'status' => LibraryStatus::PlanToWatch->value])
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'info');

        $this->assertEquals($before, $entry->fresh()->only(['status', 'completed_on', 'started_on', 'priority']));
    }

    public function test_public_collections_do_not_offer_to_add_titles_already_in_the_library(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)->firstOrFail();
        $owner = User::query()->where('username', 'admin')->firstOrFail();
        $collection = Collection::query()->create(['user_id' => $owner->id, 'name' => 'Shared', 'slug' => 'shared', 'is_public' => true]);
        $collection->titles()->attach($entry->title_id, ['position' => 0, 'added_at' => now()]);

        $this->actingAs($this->user)->get(route('collections.public', $collection->slug))
            ->assertOk()
            ->assertDontSee("titleId: {$entry->title_id},", false);
    }

    /** A wrong password must not reveal whether an account exists or is suspended. */
    public function test_suspension_is_only_revealed_after_a_correct_password(): void
    {
        $this->user->update(['is_suspended' => true]);

        $this->post(route('login.store'), ['login' => 'selwatch', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['login' => 'These credentials do not match our records.']);

        $this->post(route('login.store'), ['login' => 'selwatch', 'password' => '1234'])
            ->assertSessionHasErrors(['login' => 'Your account has been suspended by an administrator.']);
        $this->assertGuest();
    }

    public function test_reseeding_does_not_reset_an_existing_admin_password(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $admin->update(['password' => 'a-real-secret-password']);

        $this->seed(UserSeeder::class);

        $this->assertTrue(Hash::check('a-real-secret-password', $admin->fresh()->password));
    }

    public function test_demo_accounts_are_not_seeded_in_production(): void
    {
        User::query()->delete();
        $this->app['env'] = 'production';

        $this->app->make(UserSeeder::class)->run();

        $this->assertSame(0, User::query()->count());
    }
}
