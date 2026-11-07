<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactor
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('ligtas.require_admin_2fa')
            && in_array($user?->role, [Role::BarangayAdmin, Role::MunicipalAdmin], true)
            && $user->getRawOriginal('two_factor_confirmed_at') === null) {
            return redirect()->route('admin.two-factor.setup');
        }

        return $next($request);
    }
}
