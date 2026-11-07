<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Municipality;
use App\Models\ResidentProfile;
use App\Models\User;
use App\Services\ReferenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function __construct(private readonly ReferenceGenerator $references) {}

    /** @param array<string, mixed> $input */
    public function create(array $input): User
    {
        return DB::transaction(function () use ($input): User {
            $municipality = Municipality::query()->findOrFail($input['municipality_id']);
            $barangay = Barangay::query()
                ->where('municipality_id', $municipality->id)
                ->findOrFail($input['barangay_id']);

            $user = new User;
            $user->forceFill([
                'name' => $input['name'],
                'email' => $input['email'],
                'mobile' => $input['mobile'],
                'password' => Hash::make($input['password']),
                'role' => Role::Resident,
                'status' => AccountStatus::Active,
                'municipality_id' => $municipality->id,
                'barangay_id' => $barangay->id,
                'terms_version' => config('ligtas.terms_version'),
                'consented_at' => now(),
            ])->save();

            ResidentProfile::create([
                'user_id' => $user->id,
                'address' => $input['address'],
            ]);

            $household = Household::create([
                'reference' => $this->references->nextHousehold($municipality),
                'barangay_id' => $barangay->id,
                'owner_user_id' => $user->id,
                'address' => $input['address'],
            ]);

            HouseholdMember::create([
                'household_id' => $household->id,
                'full_name' => $user->name,
                'relation' => 'Head',
                'is_head' => true,
                'support_flags' => [],
            ]);

            return $user;
        });
    }
}
