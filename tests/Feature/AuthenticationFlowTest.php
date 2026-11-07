<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_each_portal(): void
    {
        foreach (['resident' => 'Resident', 'barangay' => 'Barangay Admin', 'municipal' => 'Municipal Admin'] as $portal => $label) {
            $this->get('/login?role='.$portal)
                ->assertOk()
                ->assertSee($label)
                ->assertSee('name="portal" value="'.$portal.'"', false);
        }
    }

    public function test_wrong_portal_uses_generic_error(): void
    {
        $user = $this->resident();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Strong!TestPass123',
            'portal' => 'barangay',
        ])->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_suspended_account_cannot_sign_in(): void
    {
        $user = $this->resident();
        $user->forceFill(['status' => AccountStatus::Suspended])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Strong!TestPass123',
            'portal' => 'resident',
        ])->assertSessionHasErrors(['email' => __('auth.inactive')]);

        $this->assertGuest();
    }

    public function test_successful_login_records_audit_and_redirects_to_role_home(): void
    {
        $user = $this->resident();

        $this->post('/login', [
            'email' => strtoupper($user->email),
            'password' => 'Strong!TestPass123',
            'portal' => 'resident',
        ])->assertRedirect('/resident/home');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_events', ['actor_id' => $user->id, 'action' => 'auth.login']);
    }

    public function test_resident_cannot_open_admin_dashboard(): void
    {
        $this->actingAs($this->resident())
            ->get('/barangay/dashboard')
            ->assertForbidden();
    }

    public function test_admin_must_confirm_two_factor_before_dashboard(): void
    {
        $admin = $this->resident();
        $admin->forceFill(['role' => Role::BarangayAdmin])->save();

        $this->actingAs($admin)
            ->get('/barangay/dashboard')
            ->assertRedirect(route('admin.two-factor.setup'));

        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->get('/barangay/dashboard')->assertOk();
    }

    public function test_password_confirmation_returns_admin_to_two_factor_setup(): void
    {
        $admin = $this->resident();
        $admin->forceFill(['role' => Role::BarangayAdmin])->save();

        $this->actingAs($admin->fresh())
            ->from(route('admin.two-factor.setup'))
            ->post(route('two-factor.enable'))
            ->assertRedirect(route('password.confirm'));

        $this->post(route('password.confirm.store'), ['password' => 'Strong!TestPass123'])
            ->assertRedirect(route('admin.two-factor.setup'));

        $this->from(route('admin.two-factor.setup'))
            ->post(route('two-factor.enable'))
            ->assertRedirect(route('admin.two-factor.setup'));

        $this->assertNotNull($admin->fresh()->getRawOriginal('two_factor_secret'));
    }

    public function test_suspended_session_is_revoked_on_next_request(): void
    {
        $user = $this->resident();
        $this->actingAs($user);
        $user->forceFill(['status' => AccountStatus::Suspended])->save();

        $this->get('/resident/home')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_repeated_failed_login_is_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'missing@example.com',
                'password' => 'wrong-password',
                'portal' => 'resident',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
            'portal' => 'resident',
        ])->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_admin_idle_session_expires_after_thirty_minutes(): void
    {
        $admin = $this->resident();
        $admin->forceFill([
            'role' => Role::BarangayAdmin,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($admin->fresh())
            ->withSession([
                'auth_started_at' => now()->subMinutes(32)->timestamp,
                'auth_last_activity_at' => now()->subMinutes(31)->timestamp,
            ])
            ->get('/barangay/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_password_reset_link_response_does_not_reveal_account_existence(): void
    {
        $known = $this->resident();

        $this->post('/forgot-password', ['email' => $known->email])
            ->assertSessionHas('status', __('auth_ui.reset_requested'));

        $this->post('/forgot-password', ['email' => 'missing@example.com'])
            ->assertSessionHas('status', __('auth_ui.reset_requested'));
    }

    private function resident(): User
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);

        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'role' => Role::Resident,
        ]);
    }
}
