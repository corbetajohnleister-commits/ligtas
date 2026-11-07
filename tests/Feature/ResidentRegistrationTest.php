<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResidentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_barangay_options_include_only_the_selected_municipality(): void
    {
        $selected = Municipality::factory()->create();
        $other = Municipality::factory()->create();
        $included = Barangay::factory()->create(['municipality_id' => $selected->id]);
        $excluded = Barangay::factory()->create(['municipality_id' => $other->id]);

        $this->getJson(route('municipalities.barangays', $selected))
            ->assertOk()
            ->assertExactJson([['id' => $included->id, 'name' => $included->name]])
            ->assertDontSee($excluded->name);
    }

    public function test_registration_creates_only_a_resident_and_household(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        Notification::fake();
        $this->app->bind(UncompromisedVerifier::class, fn () => new class implements UncompromisedVerifier
        {
            public function verify($data): bool
            {
                return true;
            }
        });

        $this->post('/register', [
            'name' => 'Maria Santos',
            'email' => 'MARIA@EXAMPLE.COM',
            'mobile' => '0917 555 0124',
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'address' => '24 Mabini Street',
            'password' => 'Strong!TestPass123',
            'password_confirmation' => 'Strong!TestPass123',
            'consent' => '1',
            'role' => Role::MunicipalAdmin->value,
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'maria@example.com')->firstOrFail();
        $this->assertSame(Role::Resident, $user->role);
        $this->assertSame('+639175550124', $user->mobile);
        $this->assertStringStartsWith('$argon2id$', $user->password);
        $this->assertDatabaseHas('households', ['owner_user_id' => $user->id]);
        $this->assertDatabaseHas('household_members', ['full_name' => 'Maria Santos', 'is_head' => 1]);
        $this->assertNotSame('24 Mabini Street', $user->residentProfile->getRawOriginal('address'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_a_barangay_from_another_municipality(): void
    {
        $first = Municipality::factory()->create();
        $second = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $second->id]);

        $this->post('/register', [
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'mobile' => '09175550124',
            'municipality_id' => $first->id,
            'barangay_id' => $barangay->id,
            'address' => '24 Mabini Street',
            'password' => 'Strong!TestPass123',
            'password_confirmation' => 'Strong!TestPass123',
            'consent' => '1',
        ])->assertSessionHasErrors('barangay_id');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_consent(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);

        $this->post('/register', [
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'mobile' => '09175550124',
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'address' => '24 Mabini Street',
            'password' => 'Strong!TestPass123',
            'password_confirmation' => 'Strong!TestPass123',
        ])->assertSessionHasErrors('consent');

        $this->assertDatabaseCount('users', 0);
    }
}
