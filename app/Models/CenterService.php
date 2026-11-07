<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CenterService extends Model
{
    protected $fillable = ['slug', 'label'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $service): void {
            $service->ulid ??= (string) Str::ulid();
        });
    }
}
