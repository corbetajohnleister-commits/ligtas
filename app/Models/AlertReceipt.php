<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AlertReceipt extends Model
{
    protected $fillable = ['alert_id', 'user_id', 'read_at', 'acknowledged_at'];

    protected static function booted(): void
    {
        static::creating(function (self $receipt): void {
            $receipt->ulid ??= (string) Str::ulid();
        });
    }

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'acknowledged_at' => 'datetime'];
    }
}
