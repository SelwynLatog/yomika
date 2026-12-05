<?php

namespace Tests\Feature;

use App\Enums\JournalKind;
use App\Models\ActivityLog;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\User;
use Database\Seeders\CommunitySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CommunitySeederTest extends TestCase
{
    use RefreshDatabase;

    /** @var array{password: string, members: array<int, array<string, mixed>>} */
    private array $community;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, CommunitySeeder::class]);
        $this->community = json_decode(File::get(database_path('data/community.json')), true);
    }

    public function test_every_account_in_the_community_file_exists_and_can_sign_in(): void
    {
        foreach ($this->community['members'] as $member) {
            $user = User::query()->where('username', $member['username'])->first();
            $this->assertNotNull($user, $member['username']);
            $this->assertSame($member['email'], $user->email);
            $this->assertSame($member['suspended'] ?? false, $user->is_suspended);
        }

        $member = $this->community['members'][0];
        $this->post(route('login.store'), ['login' => $member['username'], 'password' => $this->community['password']]);
        $this->assertAuthenticated();
    }

    public function test_members_track_rate_and_review_according_to_their_tastes(): void
    {
        foreach ($this->community['members'] as $member) {
            $user = User::query()->where('username', $member['username'])->firstOrFail();
            $entries = LibraryEntry::query()->forUser($user)->with('title.genres')->get();

            $this->assertNotEmpty($entries, "{$member['username']} tracks nothing");
            $avoided = $entries->filter(fn (LibraryEntry $e) => $e->title->genres->pluck('name')->intersect($member['avoids'])->isNotEmpty());
            $this->assertEmpty($avoided, "{$member['username']} tracks titles from genres they avoid");
            $this->assertTrue($entries->whereNotNull('rating')->every(fn (LibraryEntry $e) => $e->rating >= 1 && $e->rating <= 10));
        }

        $this->assertGreaterThan(10, JournalEntry::query()->publicReviews()->count());
        $this->assertTrue(JournalEntry::query()->where('kind', JournalKind::Journal)->where('is_public', false)->exists());
        $this->assertGreaterThan(5, Collection::query()->public()->count());
        $this->assertTrue(ActivityLog::query()->where('created_at', '<', now()->subMonths(6))->exists(), 'activity should span the past year');
        $this->assertTrue(User::query()->where('username', 'mika_reads')->firstOrFail()->following()->exists(), 'members follow each other');
    }

    public function test_reseeding_the_community_adds_nothing_twice(): void
    {
        $counts = fn () => [User::query()->count(), LibraryEntry::query()->count(), JournalEntry::query()->count(), ActivityLog::query()->count(), DB::table('follows')->count()];
        $before = $counts();

        $this->seed(CommunitySeeder::class);

        $this->assertSame($before, $counts());
    }

    public function test_admin_dashboard_shows_the_community_trend_and_most_tracked_titles(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('communityTrendChart', false)
            ->assertViewHas('stats', function (array $stats): bool {
                return count($stats['community_trend']) === 12
                    && array_sum(array_column($stats['community_trend'], 'new_members')) > 0
                    && array_sum(array_column($stats['community_trend'], 'reviews')) > 0
                    && $stats['most_tracked']->isNotEmpty();
            });
    }
}
