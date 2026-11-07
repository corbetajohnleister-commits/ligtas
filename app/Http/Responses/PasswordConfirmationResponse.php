<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Models\User;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse;
use Symfony\Component\HttpFoundation\Response;

class PasswordConfirmationResponse implements PasswordConfirmedResponse
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json([], 201);
        }

        $request->session()->forget('url.intended');
        $user = $request->user();

        return redirect()->to($user instanceof User && $user->role->value !== 'resident'
            ? route('admin.two-factor.setup')
            : route('resident.home'));
    }
}
