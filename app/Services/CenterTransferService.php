<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CenterOperatingStatus;
use App\Enums\CenterTransferStatus;
use App\Enums\CheckinState;
use App\Models\AuditEvent;
use App\Models\CenterTransfer;
use App\Models\Checkin;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\OccupancySnapshot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CenterTransferService
{
    public function request(Checkin $checkin, EvacuationCenter $destination, User $actor, string $reason): CenterTransfer
    {
        return DB::transaction(function () use ($checkin, $destination, $actor, $reason): CenterTransfer {
            Household::query()->whereKey($checkin->household_id)->lockForUpdate()->firstOrFail();
            $checkin = Checkin::query()->lockForUpdate()->findOrFail($checkin->id);
            $destination = EvacuationCenter::query()->lockForUpdate()->findOrFail($destination->id);
            if ($checkin->state !== CheckinState::Active) {
                throw ValidationException::withMessages(['checkin' => 'The household is no longer checked in.']);
            }
            if ($checkin->evacuation_center_id === $destination->id) {
                throw ValidationException::withMessages(['destination' => 'Choose a different center.']);
            }
            if (CenterTransfer::query()->where('household_id', $checkin->household_id)
                ->where('status', CenterTransferStatus::PendingConfirmation)->exists()) {
                throw ValidationException::withMessages(['checkin' => 'A transfer is already pending for this household.']);
            }
            $count = $checkin->members()->whereNull('checked_out_at')->count();
            if ($destination->operating_status !== CenterOperatingStatus::Active || $destination->capacity - $destination->occupancy_people < $count) {
                throw ValidationException::withMessages(['destination' => 'The receiving center is closed or has insufficient space.']);
            }
            $transfer = CenterTransfer::query()->create([
                'reference' => 'TR-'.Str::ulid(),
                'household_id' => $checkin->household_id,
                'from_center_id' => $checkin->evacuation_center_id,
                'to_center_id' => $destination->id,
                'reason' => $reason,
                'status' => CenterTransferStatus::PendingConfirmation,
                'requested_by' => $actor->id,
            ]);
            $this->audit($actor, 'transfer.requested', $transfer);

            return $transfer;
        });
    }

    public function confirm(CenterTransfer $transfer, User $actor, string $stage): CenterTransfer
    {
        return DB::transaction(function () use ($transfer, $actor, $stage): CenterTransfer {
            Household::query()->whereKey($transfer->household_id)->lockForUpdate()->firstOrFail();
            $transfer = CenterTransfer::query()->lockForUpdate()->findOrFail($transfer->id);
            if ($transfer->status !== CenterTransferStatus::PendingConfirmation) {
                throw ValidationException::withMessages(['transfer' => 'This transfer is no longer pending.']);
            }
            $centers = EvacuationCenter::query()->whereIn('id', [$transfer->from_center_id, $transfer->to_center_id])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $from = $centers->get($transfer->from_center_id);
            $to = $centers->get($transfer->to_center_id);
            if ($stage === 'departure') {
                abort_unless($actor->barangay_id === $from->barangay_id, 404);
                if ($transfer->departure_confirmed_at !== null) {
                    throw ValidationException::withMessages(['transfer' => 'Departure is already confirmed.']);
                }
                $transfer->forceFill(['departure_confirmed_by' => $actor->id, 'departure_confirmed_at' => now()])->save();
            } else {
                abort_unless($actor->barangay_id === $to->barangay_id, 404);
                if ($transfer->arrival_confirmed_at !== null) {
                    throw ValidationException::withMessages(['transfer' => 'Arrival is already confirmed.']);
                }
                $transfer->forceFill(['arrival_confirmed_by' => $actor->id, 'arrival_confirmed_at' => now()])->save();
            }
            $this->audit($actor, 'transfer.'.$stage.'_confirmed', $transfer);
            if ($transfer->departure_confirmed_at !== null && $transfer->arrival_confirmed_at !== null) {
                $this->complete($transfer, $from, $to, $actor);
            }

            return $transfer;
        });
    }

    private function complete(CenterTransfer $transfer, EvacuationCenter $from, EvacuationCenter $to, User $actor): void
    {
        $checkin = Checkin::query()->where('active_household_id', $transfer->household_id)
            ->where('evacuation_center_id', $from->id)->lockForUpdate()->firstOrFail();
        $members = $checkin->members()->whereNull('checked_out_at')->lockForUpdate()->get();
        $count = $members->count();
        if ($to->operating_status !== CenterOperatingStatus::Active || $to->occupancy_people + $count > $to->capacity) {
            throw ValidationException::withMessages(['transfer' => 'The receiving center no longer has sufficient space.']);
        }
        if ($from->occupancy_people < $count || $from->occupancy_households < 1) {
            throw new \LogicException('Source occupancy counters have drifted.');
        }
        $at = now();
        foreach ($members as $member) {
            $member->forceFill(['checked_out_at' => $at])->save();
        }
        $checkin->forceFill([
            'state' => CheckinState::Transferred,
            'active_household_id' => null,
            'checked_out_at' => $at,
            'checked_out_by' => $actor->id,
            'checkout_reason' => $transfer->reason,
            'destination' => $to->name,
        ])->save();
        $next = Checkin::query()->create([
            'household_id' => $transfer->household_id,
            'evacuation_center_id' => $to->id,
            'checked_in_at' => $at,
            'checked_in_by' => $actor->id,
            'state' => CheckinState::Active,
        ]);
        foreach ($members as $member) {
            $next->members()->create([
                'household_member_id' => $member->household_member_id,
                'checked_in_at' => $at,
            ]);
        }
        $from->forceFill([
            'occupancy_people' => $from->occupancy_people - $count,
            'occupancy_households' => $from->occupancy_households - 1,
            'version' => $from->version + 1,
        ])->save();
        $to->forceFill([
            'occupancy_people' => $to->occupancy_people + $count,
            'occupancy_households' => $to->occupancy_households + 1,
            'version' => $to->version + 1,
        ])->save();
        foreach ([$from, $to] as $center) {
            OccupancySnapshot::query()->create([
                'evacuation_center_id' => $center->id,
                'barangay_id' => $center->barangay_id,
                'people' => $center->occupancy_people,
                'households' => $center->occupancy_households,
                'capacity' => $center->capacity,
                'captured_at' => $at,
            ]);
        }
        $transfer->forceFill(['status' => CenterTransferStatus::Completed])->save();
        $this->audit($actor, 'transfer.completed', $transfer);
    }

    private function audit(User $actor, string $action, CenterTransfer $transfer): void
    {
        AuditEvent::query()->create([
            'actor_id' => $actor->id,
            'actor_role' => $actor->role->value,
            'action' => $action,
            'subject_type' => CenterTransfer::class,
            'subject_id' => $transfer->id,
            'ip' => request()->ip(),
        ]);
    }
}
