<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Concern extends Model
{
    protected $fillable = ['reference', 'resident_id', 'barangay_id', 'category', 'location', 'description', 'priority', 'status', 'submitted_at'];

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

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }
}
