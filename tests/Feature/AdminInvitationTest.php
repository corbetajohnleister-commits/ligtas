<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\AdminInvitation;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\User;
use App\Notifications\AdminInvitationNotification;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_barangay_invitation_is_signed_single_use_and_requires_two_factor_setup(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $admin = $this->municipalAdmin($municipality);
        Notification::fake();

        $this->actingAs($admin)->get(route('municipal.invitations.index'))->assertOk();

        $this->post(route('municipal.invitations.store'), [
            'name' => 'Liza Dizon', 'email' => 'liza@ligtas.gov',
            'role' => 'barangay_admin', 'barangay_id' => $barangay->id,
        ])->assertRedirect(route('municipal.invitations.index'));

        $invitation = AdminInvitation::query()->firstOrFail();
        $this->assertSame(Role::BarangayAdmin, $invitation->role);
        $this->assertSame(64, strlen($invitation->token_hash));
        $this->assertDatabaseHas('audit_events', ['action' => 'admin.invitation.created']);

        $url = null;
        Notification::assertSentOnDemand(AdminInvitationNotification::class, function (AdminInvitationNotification $notification) use (&$url): bool {
            $url = $notification->acceptUrl;

            return true;
        });
        $this->assertNotNull($url);
        $this->assertStringNotContainsString($invitation->token_hash, $url);

        $this->post(route('logout'));
        $this->get($url)->assertOk()->assertSee('Liza Dizon');
        $this->app->bind(UncompromisedVerifier::class, fn () => new class implements UncompromisedVerifier
        {
            public function verify($data): bool
            {
                return true;
            }
        });
        $this->post($url, [
            'password' => 'Strong!TestPass123',
            'password_confirmation' => 'Strong!TestPass123',
        ])->assertRedirect(route('admin.two-factor.setup'));

        $user = User::query()->where('email', 'liza@ligtas.gov')->firstOrFail();
        $this->assertSame(AccountStatus::Invited, $user->status);
        $this->get(route('admin.two-factor.setup'))->assertOk();
        $this->get(route('barangay.dashboard'))->assertRedirect(route('login'));
        $this->assertDatabaseHas('audit_events', ['action' => 'admin.invitation.accepted']);
        $this->get($url)->assertNotFound();
    }

    public function test_municipal_invitation_needs_a_different_approver(): void
    {
        $municipality = Municipality::factory()->create();
        $creator = $this->municipalAdmin($municipality);
        $approver = $this->municipalAdmin($municipality);
        Notification::fake();

        $this->actingAs($creator)->post(route('municipal.invitations.store'), [
            'name' => 'Miguel Lim', 'email' => 'miguel@ligtas.gov', 'role' => 'municipal_admin',
        ])->assertRedirect();

        $invitation = AdminInvitation::query()->firstOrFail();
        $this->assertNull($invitation->token_hash);
        Notification::assertNothingSent();
        $this->post(route('municipal.invitations.approve', $invitation))->assertForbidden();

        $this->actingAs($approver)->post(route('municipal.invitations.approve', $invitation))
            ->assertRedirect(route('municipal.invitations.index'));
        $this->assertSame($approver->id, $invitation->fresh()->approved_by);
        Notification::assertSentOnDemand(AdminInvitationNotification::class);
    }

    public function test_only_municipal_admins_can_invite_official_addresses(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $admin = $this->municipalAdmin($municipality);

        $this->actingAs($admin)->post(route('municipal.invitations.store'), [
            'name' => 'Outside User', 'email' => 'outside@example.com',
            'role' => 'barangay_admin', 'barangay_id' => $barangay->id,
        ])->assertSessionHasErrors('email');

        $resident = User::factory()->create(['municipality_id' => $municipality->id, 'barangay_id' => $barangay->id]);
        $this->actingAs($resident)->get(route('municipal.invitations.index'))->assertForbidden();
        $this->assertDatabaseCount('admin_invitations', 0);
    }

    public function test_invited_admin_becomes_active_only_after_confirming_two_factor(): void
    {
        $municipality = Municipality::factory()->create();
        $admin = $this->municipalAdmin($municipality);
        $admin->forceFill(['status' => AccountStatus::Invited, 'two_factor_confirmed_at' => null])->save();

        $this->actingAs($admin->fresh())->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->from(route('admin.two-factor.setup'))
            ->post(route('two-factor.enable'))
            ->assertRedirect(route('admin.two-factor.setup'));

        $this->assertSame(AccountStatus::Invited, $admin->fresh()->status);
        $secret = Fortify::currentEncrypter()->decrypt($admin->fresh()->two_factor_secret);
        $code = (new Google2FA)->getCurrentOtp($secret);

        $this->post(route('two-factor.confirm'), ['code' => $code])
            ->assertRedirect(route('municipal.dashboard'));
        $this->assertSame(AccountStatus::Active, $admin->fresh()->status);
        $this->get(route('municipal.dashboard'))->assertOk();
        $this->assertDatabaseHas('audit_events', ['action' => 'admin.account.activated']);
    }

    public function test_expired_invitation_link_is_rejected(): void
    {
        $municipality = Municipality::factory()->create();
        $admin = $this->municipalAdmin($municipality);
        Notification::fake();
        $this->actingAs($admin)->post(route('municipal.invitations.store'), [
            'name' => 'Liza Dizon', 'email' => 'liza@ligtas.gov',
            'role' => 'barangay_admin', 'barangay_id' => Barangay::factory()->create(['municipality_id' => $municipality->id])->id,
        ])->assertRedirect();

        $url = null;
        Notification::assertSentOnDemand(AdminInvitationNotification::class, function (AdminInvitationNotification $notification) use (&$url): bool {
            $url = $notification->acceptUrl;

            return true;
        });
        $this->post(route('logout'));
        $this->travel(73)->hours();
        $this->get($url)->assertForbidden();
    }

    public function test_approver_cannot_see_another_municipalitys_invitation(): void
    {
        $first = Municipality::factory()->create();
        $second = Municipality::factory()->create();
        $firstAdmin = $this->municipalAdmin($first);
        $secondAdmin = $this->municipalAdmin($second);
        $invitation = AdminInvitation::factory()->create([
            'municipality_id' => $first->id,
            'invited_by' => $firstAdmin->id,
        ]);

        $this->actingAs($secondAdmin)
            ->get(route('municipal.invitations.index'))
            ->assertOk()
            ->assertDontSee($invitation->email);
        $this->post(route('municipal.invitations.approve', $invitation))->assertNotFound();
    }

    public function test_resend_rotates_the_link_and_revoke_invalidates_it(): void
    {
        $municipality = Municipality::factory()->create();
        $admin = $this->municipalAdmin($municipality);
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        Notification::fake();

        $this->actingAs($admin)->post(route('municipal.invitations.store'), [
            'name' => 'Liza Dizon', 'email' => 'liza@ligtas.gov',
            'role' => 'barangay_admin', 'barangay_id' => $barangay->id,
        ])->assertRedirect();
        $invitation = AdminInvitation::query()->firstOrFail();
        $originalHash = $invitation->token_hash;
        $links = [];
        Notification::assertSentOnDemand(AdminInvitationNotification::class, function (AdminInvitationNotification $notification) use (&$links): bool {
            $links[] = $notification->acceptUrl;

            return true;
        });

        $this->post(route('municipal.invitations.resend', $invitation))->assertRedirect();
        $this->assertNotSame($originalHash, $invitation->fresh()->token_hash);
        $links = [];
        Notification::assertSentOnDemand(AdminInvitationNotification::class, function (AdminInvitationNotification $notification) use (&$links): bool {
            $links[] = $notification->acceptUrl;

            return true;
        });
        $this->assertCount(2, $links);
        $this->post(route('logout'));
        $this->get($links[0])->assertNotFound();
        $this->get($links[1])->assertOk();

        $this->actingAs($admin)->post(route('municipal.invitations.revoke', $invitation), [
            'reason' => 'Access request was cancelled', 'current_password' => 'incorrect',
        ])->assertSessionHasErrors('current_password');
        $this->assertNull($invitation->fresh()->revoked_at);
        $this->post(route('municipal.invitations.revoke', $invitation), [
            'reason' => 'Access request was cancelled', 'current_password' => 'Strong!TestPass123',
        ])->assertRedirect();
        $this->post(route('logout'));
        $this->get($links[1])->assertNotFound();
        $this->assertDatabaseHas('audit_events', ['action' => 'admin.invitation.revoked']);
    }

    private function municipalAdmin(Municipality $municipality): User
    {
        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => null,
            'role' => Role::MunicipalAdmin,
            'status' => AccountStatus::Active,
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
