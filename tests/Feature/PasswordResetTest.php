<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->member = User::query()->where('username', 'selwatch')->firstOrFail();
    }

    /** The admin creates the link; returns it as the admin page shows it. */
    private function resetLinkFor(User $user): string
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.password-reset', $user))
            ->assertRedirect()
            ->assertSessionHas('passwordResetLink.url');

        $url = session('passwordResetLink.url');
        auth()->logout();

        return $url;
    }

    public function test_admin_link_lets_the_user_choose_a_new_password_once(): void
    {
        $url = $this->resetLinkFor($this->member);
        $this->assertTrue(ActivityLog::query()->where('action', 'admin_password_reset_link')->where('subject_id', $this->member->id)->exists());

        $page = $this->get($url)->assertOk()->assertSee('Choose a new password');
        $token = $page->viewData('token');

        $this->post(route('password.store'), [
            'token' => $token, 'email' => $this->member->email,
            'password' => 'a-brand-new-password', 'password_confirmation' => 'a-brand-new-password',
        ])->assertRedirect(route('login'))->assertSessionHas('toast.type', 'success');

        $this->post(route('login.store'), ['login' => 'selwatch', 'password' => '1234'])->assertSessionHasErrors('login');
        $this->post(route('login.store'), ['login' => 'selwatch', 'password' => 'a-brand-new-password']);
        $this->assertAuthenticatedAs($this->member);
        auth()->logout();

        $this->get($url)->assertOk()->assertSee('This reset link has expired')->assertDontSee('name="password"', false);
    }

    public function test_reset_links_expire_and_a_new_link_replaces_the_old_one(): void
    {
        $first = $this->resetLinkFor($this->member);
        $second = $this->resetLinkFor($this->member);

        $this->get($first)->assertSee('This reset link has expired');
        $this->get($second)->assertSee('Choose a new password');

        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();
        $this->get($second)->assertSee('This reset link has expired');
    }

    public function test_reset_links_are_admin_only_and_not_for_your_own_or_the_primary_account(): void
    {
        $this->actingAs($this->member)->post(route('admin.users.password-reset', $this->admin))->assertForbidden();

        $otherAdmin = User::factory()->create(['role' => UserRole::Admin]);
        $attempts = [[$this->admin, $this->admin], [$otherAdmin, $otherAdmin], [$otherAdmin, $this->admin]];
        foreach ($attempts as [$acting, $target]) {
            $this->actingAs($acting)->post(route('admin.users.password-reset', $target))
                ->assertSessionMissing('passwordResetLink')
                ->assertSessionHas('toast.type', 'error');
        }
    }

    public function test_the_new_password_follows_the_password_rules(): void
    {
        $url = $this->resetLinkFor($this->member);
        $token = $this->get($url)->viewData('token');

        $this->from($url)->post(route('password.store'), [
            'token' => $token, 'email' => $this->member->email, 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertRedirect($url)->assertSessionHasErrors('password');
    }
}
