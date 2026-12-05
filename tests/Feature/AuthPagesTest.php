<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Setting;
use App\Models\Title;
use App\Support\Wallpaper;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    /**
     * Give titles real cover files so they qualify for the artwork wall.
     *
     * @return Collection<int, Title>
     */
    private function titlesWithCovers(int $count): Collection
    {
        return Title::query()->limit($count)->get()->each(function (Title $title): void {
            $title->update(['cover_path' => "covers/{$title->slug}.jpg"]);
            Storage::disk('public')->put($title->cover_path, 'image');
        });
    }

    public function test_sign_in_artwork_shows_catalog_covers_but_not_ecchi_or_horror(): void
    {
        $titles = $this->titlesWithCovers(30);
        $hidden = $titles->take(2);
        foreach (['ecchi' => 'Ecchi', 'horror' => 'Horror'] as $slug => $name) {
            $genre = Genre::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
            $hidden[$slug === 'ecchi' ? 0 : 1]->genres()->syncWithoutDetaching($genre);
        }

        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertStringContainsString('class="auth-wall', $html);
        foreach ($hidden as $title) {
            $this->assertStringNotContainsString($title->cover_path, $html);
        }
    }

    public function test_sign_in_artwork_falls_back_when_too_few_covers_exist(): void
    {
        $this->titlesWithCovers(5);

        $this->get(route('login'))->assertOk()->assertDontSee('class="auth-wall', false);
    }

    public function test_sign_in_fields_are_labelled_and_errors_show_beside_the_field(): void
    {
        $this->get(route('login'))
            ->assertSee('<label for="login"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false);

        $this->from(route('login'))->post(route('login.store'), ['login' => 'selwatch', 'password' => 'wrong-password']);

        $this->get(route('login'))
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('These credentials do not match our records.');
    }

    public function test_registration_shows_field_errors_and_the_closed_state(): void
    {
        $this->from(route('register'))->post(route('register.store'), ['name' => 'A', 'username' => 'a b', 'email' => 'not-an-email']);

        $this->get(route('register'))
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('aria-describedby="password-error password-hint"', false)
            ->assertSee('The email field must be a valid email address.');

        Setting::setValue('registration_open', false);

        $this->get(route('register'))->assertSee('Registration is closed')->assertDontSee('<form', false);
    }

    public function test_sign_in_form_sits_on_the_site_wallpaper(): void
    {
        $this->get(route('login'))
            ->assertSee("--auth-wallpaper: url('".Wallpaper::currentUrl()."')", false);
    }
}
