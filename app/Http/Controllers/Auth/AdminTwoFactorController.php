<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTwoFactorController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->getRawOriginal('two_factor_confirmed_at') !== null) {
            return redirect()->to($user->role->homePath());
        }

        return view('pages.auth.two-factor-setup', [
            'qrCode' => $user->getRawOriginal('two_factor_secret') ? base64_encode($user->twoFactorQrCodeSvg()) : null,
        ]);
    }
}
