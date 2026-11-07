<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Symfony\Component\HttpFoundation\Response;

class RoleLoginResponse implements LoginResponse, TwoFactorLoginResponse
{
    public function toResponse($request): Response
    {
        /** @var Request $request */
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $request->wantsJson()
            ? response()->json(['redirect' => $user->role->homePath()])
            : redirect()->to($user->role->homePath());
    }
}
