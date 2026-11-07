<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionLimits
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('auth_session_version') !== $request->user()?->session_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('session_expired', true);
        }

        $now = now()->timestamp;
        $started = (int) $request->session()->get('auth_started_at', $now);
        $last = (int) $request->session()->get('auth_last_activity_at', $now);
        $admin = in_array($request->user()?->role, [Role::BarangayAdmin, Role::MunicipalAdmin], true);
        $idleMinutes = $admin ? config('ligtas.admin_idle_minutes') : config('ligtas.resident_idle_minutes');
        $absoluteMinutes = $admin ? config('ligtas.admin_absolute_minutes') : config('ligtas.resident_absolute_minutes');

        if ($now - $last > $idleMinutes * 60 || $now - $started > $absoluteMinutes * 60) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('session_expired', true);
        }

        $request->session()->put('auth_started_at', $started);
        $request->session()->put('auth_last_activity_at', $now);

        return $next($request);
    }
}
