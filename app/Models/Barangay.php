<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BarangayFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Barangay extends Model
{
    /** @use HasFactory<BarangayFactory> */
    use HasFactory;

    protected $fillable = ['municipality_id', 'name', 'code', 'center_lat', 'center_lng', 'boundary_geojson'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $barangay): void {
            $barangay->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Municipality, $this> */
    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    protected function casts(): array
    {
        return ['boundary_geojson' => 'array', 'center_lat' => 'decimal:7', 'center_lng' => 'decimal:7'];
    }
}
