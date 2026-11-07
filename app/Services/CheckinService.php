<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CenterOperatingStatus;
use App\Enums\CheckinState;
use App\Models\AuditEvent;
use App\Models\Checkin;
use App\Models\CheckinMember;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\OccupancySnapshot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckinService
{
    /** @param array<int, int> $memberIds */
    public function checkIn(Household $household, EvacuationCenter $center, User $actor, array $memberIds): Checkin
    {
        $memberIds = array_values(array_unique($memberIds));
        if ($memberIds === []) {
            throw ValidationException::withMessages(['members' => 'Select at least one household member.']);
        }

        return DB::transaction(function () use ($household, $center, $actor, $memberIds): Checkin {
            $household = Household::query()->lockForUpdate()->findOrFail($household->id);
            $center = EvacuationCenter::query()->lockForUpdate()->findOrFail($center->id);
            $members = HouseholdMember::query()->where('household_id', $household->id)
                ->whereIn('id', $memberIds)->get();

            if ($members->count() !== count($memberIds)) {
                throw ValidationException::withMessages(['members' => 'All selected members must belong to this household.']);
            }
            if (Checkin::query()->where('active_household_id', $household->id)->exists()) {
                throw ValidationException::withMessages(['household' => 'This household is already checked in.']);
            }
            if ($center->operating_status !== CenterOperatingStatus::Active) {
                throw ValidationException::withMessages(['center' => 'This center is not open for check-in.']);
            }
            if ($center->occupancy_people + $members->count() > $center->capacity) {
                throw ValidationException::withMessages(['center' => 'The center has insufficient free spaces.']);
            }

            $checkin = Checkin::query()->create([
                'household_id' => $household->id,
                'evacuation_center_id' => $center->id,
                'checked_in_at' => now(),
                'checked_in_by' => $actor->id,
                'state' => CheckinState::Active,
            ]);
            foreach ($members as $member) {
                CheckinMember::query()->create([
                    'checkin_id' => $checkin->id,
                    'household_member_id' => $member->id,
                    'checked_in_at' => $checkin->checked_in_at,
                ]);
            }

            $center->forceFill([
                'occupancy_people' => $center->occupancy_people + $members->count(),
                'occupancy_households' => $center->occupancy_households + 1,
                'version' => $center->version + 1,
            ])->save();
            $this->snapshot($center);
            $this->audit($actor, 'checkin.created', $checkin);

            return $checkin;
        });
    }

    public function checkOut(Checkin $checkin, User $actor, string $reason, ?string $destination = null): Checkin
    {
        return DB::transaction(function () use ($checkin, $actor, $reason, $destination): Checkin {
            Household::query()->whereKey($checkin->household_id)->lockForUpdate()->firstOrFail();
            $checkin = Checkin::query()->lockForUpdate()->findOrFail($checkin->id);
            $center = EvacuationCenter::query()->lockForUpdate()->findOrFail($checkin->evacuation_center_id);

            if ($checkin->state !== CheckinState::Active) {
                throw ValidationException::withMessages(['checkin' => 'This household is no longer checked in.']);
            }

            $members = CheckinMember::query()->where('checkin_id', $checkin->id)
                ->whereNull('checked_out_at')->lockForUpdate()->get();
            if ($center->occupancy_people < $members->count() || $center->occupancy_households < 1) {
                throw new \LogicException('Center occupancy counters have drifted.');
            }

            $checkedOutAt = now();
            foreach ($members as $member) {
                $member->forceFill(['checked_out_at' => $checkedOutAt])->save();
            }
            $checkin->forceFill([
                'state' => CheckinState::CheckedOut,
                'active_household_id' => null,
                'checked_out_at' => $checkedOutAt,
                'checked_out_by' => $actor->id,
                'checkout_reason' => $reason,
                'destination' => $destination,
            ])->save();
            $center->forceFill([
                'occupancy_people' => $center->occupancy_people - $members->count(),
                'occupancy_households' => $center->occupancy_households - 1,
                'version' => $center->version + 1,
            ])->save();
            $this->snapshot($center);
            $this->audit($actor, 'checkin.checked_out', $checkin);

            return $checkin;
        });
    }

    private function snapshot(EvacuationCenter $center): void
    {
        OccupancySnapshot::query()->create([
            'evacuation_center_id' => $center->id,
            'barangay_id' => $center->barangay_id,
            'people' => $center->occupancy_people,
            'households' => $center->occupancy_households,
            'capacity' => $center->capacity,
            'captured_at' => now(),
        ]);
    }

    private function audit(User $actor, string $action, Checkin $checkin): void
    {
        AuditEvent::query()->create([
            'actor_id' => $actor->id,
            'actor_role' => $actor->role->value,
            'action' => $action,
            'subject_type' => Checkin::class,
            'subject_id' => $checkin->id,
            'ip' => request()->ip(),
        ]);
    }
}
