<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Str;

class RecordSuccessfulLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->save();

        request()->session()->put('auth_session_version', $event->user->session_version);

        AuditEvent::create([
            'actor_id' => $event->user->id,
            'actor_role' => $event->user->role->value,
            'action' => 'auth.login',
            'subject_type' => User::class,
            'subject_id' => $event->user->id,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'request_id' => (string) Str::ulid(),
        ]);
    }
}
