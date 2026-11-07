<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CenterTransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** @property CenterTransferStatus $status */
class CenterTransfer extends Model
{
    protected $fillable = ['reference', 'household_id', 'from_center_id', 'to_center_id', 'reason', 'status', 'requested_by', 'departure_confirmed_by', 'departure_confirmed_at', 'arrival_confirmed_by', 'arrival_confirmed_at'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $transfer): void {
            $transfer->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<EvacuationCenter, $this> */
    public function fromCenter(): BelongsTo
    {
        return $this->belongsTo(EvacuationCenter::class, 'from_center_id');
    }

    /** @return BelongsTo<EvacuationCenter, $this> */
    public function toCenter(): BelongsTo
    {
        return $this->belongsTo(EvacuationCenter::class, 'to_center_id');
    }

    protected function casts(): array
    {
        return [
            'status' => CenterTransferStatus::class,
            'departure_confirmed_at' => 'datetime',
            'arrival_confirmed_at' => 'datetime',
        ];
    }
}
