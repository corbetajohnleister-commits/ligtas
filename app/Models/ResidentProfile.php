<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ResidentProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ResidentProfile extends Model
{
    /** @use HasFactory<ResidentProfileFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'address', 'purok', 'lat', 'lng', 'notification_sms', 'notification_email'];

    protected $hidden = ['address'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $profile): void {
            $profile->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['address' => 'encrypted', 'notification_sms' => 'boolean', 'notification_email' => 'boolean'];
    }
}
