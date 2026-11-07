<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Concern extends Model
{
    protected $fillable = ['reference', 'resident_id', 'barangay_id', 'category', 'location', 'description', 'priority', 'status', 'submitted_at', 'assigned_admin_id', 'resolution_note', 'escalated_at', 'resolved_at'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $concern): void {
            $concern->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'escalated_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
