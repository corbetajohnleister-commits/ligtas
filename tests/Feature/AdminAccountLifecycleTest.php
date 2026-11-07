<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\User;
use App\Notifications\AdminReinstatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminAccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspension_revokes_sessions_and_reinstatement_does_not_restore_them(): void
    {
        $municipality = Municipality::factory()->create();
        $actor = $this->admin($municipality, Role::MunicipalAdmin);
        $target = $this->admin($municipality, Role::BarangayAdmin);
        Notification::fake();
        DB::table('sessions')->insert([
            'id' => 'old-admin-session', 'user_id' => $target->id,
            'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($actor)->get(route('municipal.accounts.index'))
            ->assertOk()->assertSee($target->email);
        $this->post(route('municipal.accounts.suspend', $target), [
            'reason' => 'Role assignment under review',
            'current_password' => 'Strong!TestPass123',
        ])->assertRedirect(route('municipal.accounts.index'));

        $this->assertSame(AccountStatus::Suspended, $target->fresh()->status);
        $this->assertSame(2, $target->fresh()->session_version);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-admin-session']);
        $this->assertDatabaseHas('audit_events', ['action' => 'admin.account.suspend', 'subject_id' => $target->id]);

        $this->post(route('municipal.accounts.reinstate', $target), [
            'reason' => 'Role assignment was confirmed',
            'current_password' => 'Strong!TestPass123',
        ])->assertRedirect(route('municipal.accounts.index'));

        $this->assertSame(AccountStatus::Active, $target->fresh()->status);
        Notification::assertSentTo($target, AdminReinstatedNotification::class);
        $this->actingAs($target->fresh())->withSession(['auth_session_version' => 1])
            ->get(route('barangay.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_self_suspension_and_last_municipal_admin_are_denied(): void
    {
        $municipality = Municipality::factory()->create();
        $actor = $this->admin($municipality, Role::MunicipalAdmin);
        $this->actingAs($actor)->post(route('municipal.accounts.suspend', $actor), [
            'reason' => 'Trying self suspension', 'current_password' => 'Strong!TestPass123',
        ])->assertForbidden();

        $second = $this->admin($municipality, Role::MunicipalAdmin);
        $this->post(route('municipal.accounts.suspend', $second), [
            'reason' => 'Temporary transfer of duties', 'current_password' => 'Strong!TestPass123',
        ])->assertRedirect();
        $this->assertSame(AccountStatus::Suspended, $second->fresh()->status);
        $this->post(route('municipal.accounts.suspend', $actor), [
            'reason' => 'Trying self suspension', 'current_password' => 'Strong!TestPass123',
        ])->assertForbidden();
    }

    public function test_other_municipality_is_hidden_and_actions_require_password_and_reason(): void
    {
        $first = Municipality::factory()->create();
        $second = Municipality::factory()->create();
        $actor = $this->admin($first, Role::MunicipalAdmin);
        $remote = $this->admin($second, Role::BarangayAdmin);
        $local = $this->admin($first, Role::BarangayAdmin);

        $this->actingAs($actor)->get(route('municipal.accounts.index'))
            ->assertOk()->assertDontSee($remote->email);
        $this->post(route('municipal.accounts.suspend', $remote), [
            'reason' => 'Wrong municipality account', 'current_password' => 'Strong!TestPass123',
        ])->assertNotFound();
        $this->post(route('municipal.accounts.suspend', $local), [
            'reason' => 'short', 'current_password' => 'incorrect',
        ])->assertSessionHasErrors(['reason', 'current_password']);
        $this->assertSame(AccountStatus::Active, $local->fresh()->status);
    }

    private function admin(Municipality $municipality, Role $role): User
    {
        $barangay = $role === Role::BarangayAdmin
            ? Barangay::factory()->create(['municipality_id' => $municipality->id]) : null;

        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay?->id,
            'role' => $role,
            'status' => AccountStatus::Active,
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
