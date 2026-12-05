<?php

namespace Tests\Feature;

use App\Enums\LibraryStatus;
use App\Enums\PriorityLevel;
use App\Models\LibraryEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::query()->where('username', 'selwatch')->firstOrFail();
    }

    public function test_signed_in_home_summarises_the_users_own_library(): void
    {
        $backlogCount = LibraryEntry::query()->forUser($this->user)
            ->whereIn('status', [LibraryStatus::PlanToWatch, LibraryStatus::PlanToRead])->count();

        $this->actingAs($this->user)->get(route('home'))
            ->assertOk()
            ->assertSee('Your Library')
            ->assertSee(route('backlog.index'), false)
            ->assertSee((string) $backlogCount);
    }

    public function test_up_next_lists_the_highest_priority_backlog_title_first(): void
    {
        $top = LibraryEntry::query()->forUser($this->user)
            ->where('priority', PriorityLevel::High)
            ->whereIn('status', [LibraryStatus::PlanToWatch, LibraryStatus::PlanToRead])
            ->with('title')->firstOrFail();

        $this->actingAs($this->user)->get(route('home'))
            ->assertSeeInOrder(['Up Next', e($top->title->title)], false);
    }

    /** The in-progress strip holds watching and reading, so its link must not filter to watching only. */
    public function test_in_progress_link_does_not_filter_to_watching_only(): void
    {
        $this->actingAs($this->user)->get(route('home'))
            ->assertDontSee(route('library.index', ['status' => 'watching']), false);
    }

    public function test_guests_do_not_see_the_personal_dashboard(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('Up Next')->assertDontSee('Your Library');
    }
}
