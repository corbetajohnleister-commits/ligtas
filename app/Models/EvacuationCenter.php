<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CenterOperatingStatus;
use Database\Factories\EvacuationCenterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** @property CenterOperatingStatus $operating_status */
class EvacuationCenter extends Model
{
    /** @use HasFactory<EvacuationCenterFactory> */
    use HasFactory;

    protected $fillable = ['reference', 'barangay_id', 'name', 'address', 'purok', 'lat', 'lng', 'capacity', 'operating_status', 'access_note', 'lead_name', 'lead_mobile', 'responsible_admin_id', 'verified_at', 'verified_by', 'occupancy_people', 'occupancy_households', 'version'];

    protected $hidden = ['lead_mobile'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $center): void {
            $center->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** @return BelongsTo<User, $this> */
    public function responsibleAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_admin_id');
    }

    /** @return BelongsToMany<CenterService, $this, CenterServiceAssignment> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(CenterService::class, 'center_service')->using(CenterServiceAssignment::class)->withTimestamps();
    }

    /** @return HasMany<Checkin, $this> */
    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    protected function casts(): array
    {
        return [
            'operating_status' => CenterOperatingStatus::class,
            'lead_mobile' => 'encrypted',
            'lat' => 'decimal:7', 'lng' => 'decimal:7',
            'verified_at' => 'datetime',
            'capacity' => 'integer', 'occupancy_people' => 'integer', 'occupancy_households' => 'integer', 'version' => 'integer',
        ];
    }
}
