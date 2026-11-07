<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class StockTransaction extends Model
{
    protected $fillable = ['stock_item_id', 'actor_id', 'type', 'quantity', 'note'];

    protected static function booted(): void
    {
        static::creating(function (self $transaction): void {
            $transaction->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<StockItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}
