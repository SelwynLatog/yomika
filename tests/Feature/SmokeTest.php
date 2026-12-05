<?php

namespace Tests\Feature;

use App\Enums\LibraryStatus;
use App\Enums\ProgressMetric;
use App\Models\Collection;
use App\Models\LibraryEntry;
use App\Models\Title;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_selwatch_can_visit_all_parameterless_user_routes_and_gets_403_on_admin(): void
    {
        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();

        $this->actingAs($selwatch);

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(function (\Illuminate\Routing\Route $route) {
                if (! in_array('GET', $route->methods(), true)) {
                    return false;
                }

                $name = $route->getName();
                if (! $name) {
                    return false;
                }

                if (in_array($name, ['login', 'register', 'up'], true) || str_starts_with($name, 'storage.')) {
                    return false;
                }

                // Skip routes with required parameters
                return count($route->parameterNames()) === 0;
            });

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $name = $route->getName();
            $response = $this->get(route($name));

            if (str_starts_with($name, 'admin.')) {
                $response->assertForbidden();
            } else {
                $this->assertTrue(
                    $response->isSuccessful() || $response->isRedirect(),
                    "Route [{$name}] returned unexpected status {$response->status()}"
                );
            }
        }
    }

    public function test_admin_can_visit_all_parameterless_admin_routes(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $adminRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(function (\Illuminate\Routing\Route $route) {
                $name = $route->getName();

                return $name
                    && str_starts_with($name, 'admin.')
                    && in_array('GET', $route->methods(), true)
                    && count($route->parameterNames()) === 0;
            });

        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $route) {
            $name = $route->getName();
            $response = $this->get(route($name));

            $this->assertTrue(
                $response->isSuccessful() || $response->isRedirect(),
                "Admin route [{$name}] returned unexpected status {$response->status()}"
            );
        }
    }

    public function test_selwatch_can_log_in_with_four_character_password_and_suspended_user_cannot(): void
    {
        $response = $this->post(route('login.store'), [
            'login' => 'selwatch',
            'password' => '1234',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $this->post(route('logout'));

        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();
        $selwatch->update(['is_suspended' => true]);

        $blocked = $this->post(route('login.store'), [
            'login' => 'selwatch@yomika.test',
            'password' => '1234',
        ]);

        $blocked->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_progress_auto_completes_when_reaching_total_and_rejects_out_of_bounds(): void
    {
        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();
        $this->actingAs($selwatch);

        $vinland = Title::query()->where('title', 'Vinland Saga')->where('format', 'TV')->firstOrFail();
        $entry = LibraryEntry::query()
            ->forUser($selwatch)
            ->where('title_id', $vinland->id)
            ->firstOrFail();

        $bad = $this->postJson(route('library.progress', $entry), [
            'metric' => ProgressMetric::Episodes->value,
            'value' => 999,
        ]);
        $bad->assertStatus(422);

        $ok = $this->postJson(route('library.progress', $entry), [
            'metric' => ProgressMetric::Episodes->value,
            'value' => 24,
        ]);

        $ok->assertOk()
            ->assertJsonPath('status', LibraryStatus::Completed->value)
            ->assertJsonPath('completed_now', true);

        $entry->refresh();
        $this->assertSame(LibraryStatus::Completed, $entry->status);
        $this->assertNotNull($entry->completed_on);
    }

    public function test_private_collections_and_parameterized_public_routes_behave_properly(): void
    {
        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $privateCol = Collection::query()->create([
            'user_id' => $selwatch->id,
            'name' => 'Secret Watchlist',
            'slug' => 'secret-watchlist',
            'is_public' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('collections.public', $privateCol->slug))
            ->assertForbidden();

        $title = Title::query()->where('slug', '3-gatsu-no-lion')->firstOrFail();
        $this->actingAs($selwatch)
            ->get(route('catalog.show', $title->slug))
            ->assertOk();

        $this->actingAs($selwatch)
            ->get(route('yearbook.show', ['year' => 2026]))
            ->assertOk();
    }
}
