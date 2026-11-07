<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CheckinState;
use Database\Factories\CheckinFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** @property CheckinState $state */
class Checkin extends Model
{
    /** @use HasFactory<CheckinFactory> */
    use HasFactory;

    protected $fillable = ['household_id', 'evacuation_center_id', 'active_household_id', 'checked_in_at', 'checked_in_by', 'checked_out_at', 'checked_out_by', 'checkout_reason', 'destination', 'state'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $checkin): void {
            $checkin->ulid ??= (string) Str::ulid();
            if ($checkin->state === CheckinState::Active) {
                $checkin->active_household_id = $checkin->household_id;
            }
        });
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<EvacuationCenter, $this> */
    public function center(): BelongsTo
    {
        return $this->belongsTo(EvacuationCenter::class, 'evacuation_center_id');
    }

    /** @return HasMany<CheckinMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(CheckinMember::class);
    }

    protected function casts(): array
    {
        return ['state' => CheckinState::class, 'checked_in_at' => 'datetime', 'checked_out_at' => 'datetime'];
    }
}
