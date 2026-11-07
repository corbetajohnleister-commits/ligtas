<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Str;

class CenterServiceAssignment extends Pivot
{
    protected $table = 'center_service';

    public $incrementing = true;

    protected static function booted(): void
    {
        static::creating(function (self $assignment): void {
            $assignment->ulid ??= (string) Str::ulid();
        });
    }
}
