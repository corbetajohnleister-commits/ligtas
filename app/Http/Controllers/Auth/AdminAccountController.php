<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeAdminStatusRequest;
use App\Models\AuditEvent;
use App\Models\Municipality;
use App\Models\User;
use App\Notifications\AdminReinstatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        return view('pages.auth.accounts', [
            'accounts' => User::query()->with('barangay')
                ->where('municipality_id', $request->user()->municipality_id)
                ->whereIn('role', [Role::BarangayAdmin->value, Role::MunicipalAdmin->value])
                ->orderBy('name')->paginate(config('ligtas.page_size')),
        ]);
    }

    public function suspend(ChangeAdminStatusRequest $request, User $user): RedirectResponse
    {
        $this->changeStatus($request, $user, AccountStatus::Suspended, 'suspend');

        return redirect()->route('municipal.accounts.index')->with('status', 'Admin account suspended.');
    }

    public function reinstate(ChangeAdminStatusRequest $request, User $user): RedirectResponse
    {
        $this->changeStatus($request, $user, AccountStatus::Active, 'reinstate');
        $user->notify(new AdminReinstatedNotification);

        return redirect()->route('municipal.accounts.index')->with('status', 'Admin account reinstated.');
    }

    private function changeStatus(ChangeAdminStatusRequest $request, User $user, AccountStatus $status, string $ability): void
    {
        abort_unless($user->municipality_id === $request->user()->municipality_id, 404);

        DB::transaction(function () use ($request, $user, $status, $ability): void {
            Municipality::query()->whereKey($user->municipality_id)->lockForUpdate()->firstOrFail();
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            Gate::authorize($ability, $locked);

            $prior = $locked->status;
            $attributes = ['status' => $status];
            if ($status === AccountStatus::Suspended) {
                $attributes['session_version'] = $locked->session_version + 1;
                $attributes['remember_token'] = Str::random(60);
            }

            $locked->forceFill($attributes)->save();
            if ($status === AccountStatus::Suspended) {
                DB::table('sessions')->where('user_id', $locked->id)->delete();
            }

            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role->value,
                'action' => 'admin.account.'.$ability,
                'subject_type' => User::class,
                'subject_id' => $locked->id,
                'before' => ['status' => $prior->value],
                'after' => ['status' => $status->value, 'reason' => $request->validated('reason')],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });
    }
}
