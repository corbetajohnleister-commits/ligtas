<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class OccupancySnapshot extends Model
{
    protected $fillable = ['evacuation_center_id', 'barangay_id', 'people', 'households', 'capacity', 'captured_at'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $snapshot): void {
            $snapshot->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<EvacuationCenter, $this> */
    public function center(): BelongsTo
    {
        return $this->belongsTo(EvacuationCenter::class, 'evacuation_center_id');
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    protected function casts(): array
    {
        return ['captured_at' => 'datetime'];
    }
}
