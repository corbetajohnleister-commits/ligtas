<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Enums\AccountStatus;
use App\Models\AuditEvent;
use App\Models\User;
use Laravel\Fortify\Contracts\TwoFactorConfirmedResponse as TwoFactorConfirmedResponseContract;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorConfirmedResponse implements TwoFactorConfirmedResponseContract
{
    public function toResponse($request): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->status === AccountStatus::Invited) {
            $user->forceFill(['status' => AccountStatus::Active])->save();
            $request->session()->regenerate();
            AuditEvent::query()->create([
                'actor_id' => $user->id,
                'actor_role' => $user->role->value,
                'action' => 'admin.account.activated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'ip' => $request->ip(),
            ]);
        }

        return $request->wantsJson() ? response()->json([], 200) : redirect()->to($user->role->homePath());
    }
}
