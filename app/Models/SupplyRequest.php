<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SupplyRequest extends Model
{
    protected $fillable = ['reference', 'barangay_id', 'stock_item_id', 'quantity', 'priority', 'reason', 'status', 'requested_by', 'reviewed_by', 'review_note', 'reviewed_at'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $request): void {
            $request->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** @return BelongsTo<StockItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'reviewed_at' => 'datetime'];
    }
}
