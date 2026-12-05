<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::query()->where('username', 'selwatch')->firstOrFail();
    }

    /**
     * @return array<int, string>
     */
    private function navHrefs(string $html, string $label): array
    {
        $this->assertMatchesRegularExpression('/<nav[^>]*aria-label="'.$label.'"/', $html, "Missing nav [{$label}]");
        preg_match('/<nav[^>]*aria-label="'.$label.'"[^>]*>(.*?)<\/nav>/s', $html, $nav);
        preg_match_all('/href="([^"]+)"/', $nav[1], $hrefs);

        return $hrefs[1];
    }

    public function test_desktop_and_mobile_share_the_same_five_primary_destinations(): void
    {
        $html = $this->actingAs($this->user)->get(route('home'))->getContent();

        $expected = [route('home'), route('library.index'), route('catalog.index'), route('journal.index'), route('stats.index')];

        $this->assertSame($expected, $this->navHrefs($html, 'Main'));
        $this->assertSame($expected, $this->navHrefs($html, 'Main mobile'));
    }

    public function test_guests_get_public_destinations_and_sign_in(): void
    {
        $html = $this->get(route('home'))->getContent();

        $this->assertSame([route('home'), route('catalog.index'), route('reviews.public')], $this->navHrefs($html, 'Main'));
        $this->assertContains(route('login'), $this->navHrefs($html, 'Main mobile'));
    }

    public function test_active_destination_is_marked_for_assistive_technology(): void
    {
        $html = $this->actingAs($this->user)->get(route('backlog.index'))->getContent();

        preg_match('/<nav[^>]*aria-label="Main"[^>]*>(.*?)<\/nav>/s', $html, $nav);
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('library.index'), '/').'"[^>]*aria-current="page"/', $nav[1]);
        $this->assertSame(1, substr_count($nav[1], 'aria-current="page"'));
    }

    public function test_global_search_is_available_on_small_screens(): void
    {
        $html = $this->actingAs($this->user)->get(route('home'))->getContent();

        preg_match('/<form(?:[^>"]|"[^"]*")*role="search"(?:[^>"]|"[^"]*")*>/', $html, $form);
        $this->assertNotEmpty($form, 'Header search form missing');
        $this->assertStringNotContainsString('hidden', $form[0]);
    }

    /** Pages that are not primary destinations are reachable from their section's sub-navigation. */
    public function test_section_navigation_reaches_every_secondary_page(): void
    {
        $sections = [
            'library.index' => ['backlog.index', 'shelf.index', 'collections.index', 'progress.history'],
            'journal.index' => ['reviews.public'],
            'stats.index' => ['yearbook.current'],
            'notifications.index' => ['activity.index'],
        ];

        foreach ($sections as $page => $targets) {
            $hrefs = $this->navHrefs($this->actingAs($this->user)->get(route($page))->getContent(), 'Section');

            foreach ($targets as $target) {
                $this->assertContains(route($target), $hrefs, "[{$page}] section nav does not link to [{$target}]");
            }
        }
    }
}
