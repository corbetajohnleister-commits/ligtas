<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\HouseholdMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HouseholdMember extends Model
{
    /** @use HasFactory<HouseholdMemberFactory> */
    use HasFactory;

    protected $fillable = ['household_id', 'full_name', 'age', 'relation', 'is_head', 'support_flags', 'support_notes'];

    protected $hidden = ['support_notes'];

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

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    protected function casts(): array
    {
        return ['is_head' => 'boolean', 'support_flags' => 'array', 'support_notes' => 'encrypted'];
    }
}
