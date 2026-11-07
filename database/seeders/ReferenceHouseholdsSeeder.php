<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\CheckinState;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Checkin;
use App\Models\CheckinMember;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Municipality;
use App\Models\OccupancySnapshot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ReferenceHouseholdsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing', 'demo'])) {
            throw new \RuntimeException('Reference households may only be seeded in local, testing, or demo environments.');
        }

        $this->call(ReferenceCentersSeeder::class);

        DB::transaction(function (): void {
            $municipality = Municipality::query()->where('code', 'MALISBONG')->firstOrFail();
            $barangays = Barangay::query()->where('municipality_id', $municipality->id)->get()->keyBy('code');
            $admins = $this->admins($municipality, $barangays);
            $centers = EvacuationCenter::query()->get()->keyBy('reference');
            $clock = Carbon::parse(config('ligtas.demo_now') ?? 'now', config('ligtas.timezone'));
            $number = 50;
            $barangayIndex = ['P' => 0, 'SI' => 0, 'SA' => 0, 'R' => 0];
            $childLimits = ['P' => 160, 'SI' => 25, 'SA' => 76, 'R' => 25];
            $supportLimits = ['P' => 27, 'SI' => 4, 'SA' => 12, 'R' => 4];

            foreach ([
                ['EC-P01', 'P', 80], ['EC-P02', 'P', 120], ['EC-SI01', 'SI', 30],
                ['EC-SA01', 'SA', 84], ['EC-R01', 'R', 25],
            ] as [$reference, $code, $count]) {
                $center = $centers->get($reference);
                $barangay = $barangays->get($code);

                for ($position = 0; $position < $count; $position++, $number++, $barangayIndex[$code]++) {
                    $householdReference = sprintf('HH-2026-%04d', $number);
                    $existing = Household::query()->where('reference', $householdReference)->first();
                    if ($existing?->owner_user_id !== null) {
                        throw new \RuntimeException('Reference household collides with a resident account: '.$householdReference);
                    }
                    $household = $existing ?? Household::query()->create([
                        'reference' => $householdReference,
                        'barangay_id' => $barangay->id,
                        'address' => 'Purok 2, '.$barangay->name.', Malisbong',
                        'purok' => 'Purok 2',
                    ]);

                    if (Checkin::query()->where('household_id', $household->id)->exists()) {
                        continue;
                    }

                    $hasChild = $barangayIndex[$code] < $childLimits[$code];
                    $hasSupport = $barangayIndex[$code] < $supportLimits[$code] || ($code === 'P' && $number === 80);
                    $surname = [79 => 'Villanueva', 80 => 'Santos', 118 => 'Flores', 120 => 'Garcia', 214 => 'Reyes', 298 => 'Dela Cruz', 331 => 'Ramos'][$number] ?? fake()->lastName();
                    $names = $number === 80
                        ? ['Maria Santos', 'Joel Santos', 'Ana Santos', 'Elena Santos']
                        : [fake()->firstName().' '.$surname, fake()->firstName().' '.$surname, fake()->firstName().' '.$surname, fake()->firstName().' '.$surname];
                    $ages = $number === 80 ? [34, 36, 8, 68] : [34, 36, $hasChild ? 8 : 41, $hasSupport ? 68 : 45];
                    $members = [];

                    foreach ($names as $index => $name) {
                        $flags = $index === 3 && $hasSupport ? ['mobility_aid'] : [];
                        if ($number === 80) {
                            $flags = match ($index) {
                                2 => ['child_supervision'], 3 => ['mobility_aid', 'medication'], default => []
                            };
                        }
                        $members[] = HouseholdMember::query()->create([
                            'household_id' => $household->id,
                            'full_name' => $name,
                            'age' => $ages[$index],
                            'relation' => ['Head', 'Spouse', 'Child', 'Relative'][$index],
                            'is_head' => $index === 0,
                            'support_flags' => $flags,
                            'support_notes' => $flags === [] ? null : 'Demo support needs for coordination.',
                        ]);
                    }

                    $checkin = Checkin::query()->create([
                        'household_id' => $household->id,
                        'evacuation_center_id' => $center->id,
                        'checked_in_at' => $clock,
                        'checked_in_by' => $admins[$code]->id,
                        'state' => CheckinState::Active,
                    ]);
                    foreach ($members as $member) {
                        CheckinMember::query()->create([
                            'checkin_id' => $checkin->id,
                            'household_member_id' => $member->id,
                            'checked_in_at' => $clock,
                        ]);
                    }
                }

                if (! OccupancySnapshot::query()->where('evacuation_center_id', $center->id)->exists()) {
                    OccupancySnapshot::query()->create([
                        'evacuation_center_id' => $center->id,
                        'barangay_id' => $barangay->id,
                        'people' => $center->occupancy_people,
                        'households' => $center->occupancy_households,
                        'capacity' => $center->capacity,
                        'captured_at' => $clock,
                    ]);
                }
            }

            DB::table('reference_sequences')->insertOrIgnore([
                'ulid' => (string) Str::ulid(), 'municipality_id' => $municipality->id,
                'entity' => 'household', 'year' => 2026, 'next_number' => 388,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('reference_sequences')->where('municipality_id', $municipality->id)
                ->where('entity', 'household')->where('year', 2026)
                ->where('next_number', '<', 388)->update(['next_number' => 388, 'updated_at' => now()]);
        });
    }

    /** @param Collection<string, Barangay> $barangays
     * @return array<string, User>
     */
    private function admins(Municipality $municipality, $barangays): array
    {
        $result = [];
        foreach ([
            ['P', 'Jose Reyes', 'jose.reyes@ligtas.gov', AccountStatus::Active],
            ['SI', 'Liza Dizon', 'liza.dizon@ligtas.gov', AccountStatus::Active],
            ['SA', 'Marco Garcia', 'marco.garcia@ligtas.gov', AccountStatus::Active],
            ['R', 'Rosa Ramos', 'rosa.ramos@ligtas.gov', AccountStatus::Active],
        ] as [$code, $name, $email, $status]) {
            $admin = User::query()->where('email', $email)->first();
            if ($admin === null) {
                $admin = new User;
                $admin->forceFill([
                    'name' => $name, 'email' => $email,
                    'password' => Hash::make(Str::random(64)),
                    'role' => Role::BarangayAdmin, 'status' => $status,
                    'municipality_id' => $municipality->id,
                    'barangay_id' => $barangays->get($code)->id,
                    'email_verified_at' => now(),
                ])->save();
            }
            $result[$code] = $admin;
        }

        return $result;
    }
}
