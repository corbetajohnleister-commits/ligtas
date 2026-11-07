<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\AdminInvitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Role $role
 * @property Carbon|null $expires_at
 * @property Carbon|null $approved_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $revoked_at
 */
class AdminInvitation extends Model
{
    /** @use HasFactory<AdminInvitationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email', 'role', 'municipality_id', 'barangay_id', 'token_hash', 'expires_at', 'invited_by', 'approved_by', 'approved_at', 'accepted_at', 'revoked_at'];

    protected $hidden = ['token_hash'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $invitation): void {
            $invitation->ulid ??= (string) Str::ulid();
        });
    }

    /** @return BelongsTo<Municipality, $this> */
    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    /** @return BelongsTo<Barangay, $this> */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    protected function casts(): array
    {
        return ['role' => Role::class, 'expires_at' => 'datetime', 'approved_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
