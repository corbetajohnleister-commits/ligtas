<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CheckinMember extends Model
{
    protected $fillable = ['checkin_id', 'household_member_id', 'checked_in_at', 'checked_out_at'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $member): void {
            $member->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Checkin, $this> */
    public function checkin(): BelongsTo
    {
        return $this->belongsTo(Checkin::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function householdMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class);
    }

    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime', 'checked_out_at' => 'datetime'];
    }
}
