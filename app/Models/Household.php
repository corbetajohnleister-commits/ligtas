<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\HouseholdFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Household extends Model
{
    /** @use HasFactory<HouseholdFactory> */
    use HasFactory;

    protected $fillable = ['reference', 'barangay_id', 'owner_user_id', 'address', 'purok', 'lat', 'lng', 'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_mobile', 'emergency_contact_note'];

    protected $hidden = ['address', 'emergency_contact_name', 'emergency_contact_mobile', 'emergency_contact_note'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $household): void {
            $household->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /** @return HasMany<HouseholdMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(HouseholdMember::class);
    }

    /** @return HasMany<Checkin, $this> */
    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    protected function casts(): array
    {
        return [
            'address' => 'encrypted',
            'emergency_contact_name' => 'encrypted',
            'emergency_contact_mobile' => 'encrypted',
            'emergency_contact_note' => 'encrypted',
        ];
    }
}
