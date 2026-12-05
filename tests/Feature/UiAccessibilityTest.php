<?php

namespace Tests\Feature;

use App\Models\LibraryEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::query()->where('username', 'selwatch')->firstOrFail();
    }

    /** Every overlay is a real dialog (role, aria-modal) rather than a bare fixed div. */
    public function test_overlays_are_accessible_dialogs(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)->with('title')->firstOrFail();

        foreach ([route('shelf.index'), route('backlog.index'), route('catalog.show', $entry->title->slug)] as $url) {
            $html = $this->actingAs($this->user)->get($url)->assertOk()->getContent();

            $overlays = substr_count($html, 'fixed inset-0 z-50');
            $this->assertGreaterThan(0, $overlays, "No overlay rendered on {$url}");
            $this->assertSame($overlays, substr_count($html, 'role="dialog"'), "Overlay without role=dialog on {$url}");
            $this->assertSame($overlays, substr_count($html, 'aria-modal="true"'), "Overlay without aria-modal on {$url}");
        }
    }

    /** Page content must not form a stacking context that traps its dialogs beneath the app chrome. */
    public function test_main_region_does_not_trap_dialogs_below_chrome(): void
    {
        $html = $this->actingAs($this->user)->get(route('shelf.index'))->getContent();

        $this->assertMatchesRegularExpression('/<main[^>]*>/', $html);
        preg_match('/<main[^>]*>/', $html, $main);
        $this->assertStringNotContainsString('z-', $main[0]);
    }

    public function test_toasts_are_announced_to_assistive_technology(): void
    {
        $this->actingAs($this->user)->get(route('home'))
            ->assertSee('aria-live="polite"', false);
    }

    /** Each visible label is tied to its control, either by `for` or by wrapping it. */
    public function test_form_labels_are_associated_with_controls(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)->with('title')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $pages = [
            [$this->user, route('settings.edit')],
            [$this->user, route('journal.create')],
            [$this->user, route('collections.create')],
            [$this->user, route('shelf.index')],
            [$this->user, route('library.index')],
            [$this->user, route('catalog.show', $entry->title->slug)],
            [$admin, route('admin.titles.create')],
            [$admin, route('admin.settings.index')],
        ];

        foreach ($pages as [$who, $url]) {
            $html = $this->actingAs($who)->get($url)->assertOk()->getContent();

            preg_match_all('/<label\b([^>]*)>(.*?)<\/label>/s', $html, $labels, PREG_SET_ORDER);
            foreach ($labels as [$whole, $attrs, $inner]) {
                $associated = str_contains($attrs, 'for=') || preg_match('/<(input|select|textarea)\b/', $inner);
                $this->assertTrue((bool) $associated, "Unassociated label on {$url}: ".trim(strip_tags($whole)));
            }
        }
    }

    public function test_validation_errors_render_next_to_the_field(): void
    {
        $this->actingAs($this->user)
            ->from(route('journal.create'))
            ->followingRedirects()
            ->post(route('journal.store'), ['kind' => 'review'])
            ->assertSee('field-error', false)
            ->assertDontSee('highlighted fields');
    }

    public function test_continue_pill_stays_off_admin_pages(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        LibraryEntry::query()->forUser($this->user)->firstOrFail()->update(['user_id' => $admin->id, 'status' => 'watching', 'last_progress_at' => now()]);

        $this->actingAs($admin)->get(route('home'))->assertSee('Continue where you left off');
        $this->actingAs($admin)->get(route('admin.users.index'))->assertDontSee('Continue where you left off');
    }

    public function test_admin_users_are_listed_in_a_table_with_labelled_role_pickers(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $html = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->getContent();

        $this->assertStringContainsString('<th scope="col">User</th>', $html);
        $this->assertDoesNotMatchRegularExpression('/<select(?![^>]*aria-label)[^>]*name="role"[^>]*class="glass-input !py-1/', $html);
    }

    public function test_appearance_settings_offer_glass_presets(): void
    {
        $this->actingAs($this->user)->get(route('settings.edit', ['tab' => 'appearance']))
            ->assertOk()
            ->assertSeeInOrder(['Glass Style', 'Balanced', 'Clear', 'Frosted', 'Fine-tune']);
    }
}
