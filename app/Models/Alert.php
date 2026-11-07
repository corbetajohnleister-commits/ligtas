<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Alert extends Model
{
    protected $fillable = ['reference', 'municipality_id', 'barangay_id', 'severity', 'title', 'body', 'status', 'published_at', 'expires_at', 'created_by'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $alert): void {
            $alert->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** @return HasMany<AlertReceipt, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(AlertReceipt::class);
    }

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
