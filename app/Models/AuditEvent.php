<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AuditEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditEvent extends Model
{
    /** @use HasFactory<AuditEventFactory> */
    use HasFactory;

    protected $fillable = ['actor_id', 'actor_role', 'action', 'subject_type', 'subject_id', 'before', 'after', 'ip', 'user_agent', 'request_id'];

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            $event->ulid ??= (string) Str::ulid();
        });

        static::updating(function (): never {
            throw new \LogicException('Audit events are append only.');
        });

        static::deleting(function (): never {
            throw new \LogicException('Audit events are append only.');
        });
    }

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }
}
