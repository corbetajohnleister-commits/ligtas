<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StockItem extends Model
{
    protected $fillable = ['barangay_id', 'name', 'category', 'unit', 'quantity', 'target_quantity', 'minimum_quantity', 'version'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $item): void {
            $item->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** @return HasMany<StockTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'target_quantity' => 'integer', 'minimum_quantity' => 'integer', 'version' => 'integer'];
    }
}
