<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptAdminInvitationRequest;
use App\Http\Requests\RevokeAdminInvitationRequest;
use App\Http\Requests\StoreAdminInvitationRequest;
use App\Models\AdminInvitation;
use App\Models\AuditEvent;
use App\Models\Barangay;
use App\Models\User;
use App\Notifications\AdminInvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminInvitationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::Authorize('viewAny', AdminInvitation::class);

        return view('pages.auth.invitations', [
            'invitations' => AdminInvitation::query()->where('municipality_id', $request->user()->municipality_id)
                ->latest()->paginate(20),
            'barangays' => Barangay::query()->where('municipality_id', $request->user()->municipality_id)
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreAdminInvitationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $actor = $request->user();

        if (AdminInvitation::query()->where('email', $data['email'])->whereNull('accepted_at')
            ->whereNull('revoked_at')->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->exists()) {
            throw ValidationException::withMessages(['email' => 'An active invitation already exists for this address.']);
        }

        $role = Role::from($data['role']);
        $token = $role === Role::BarangayAdmin ? Str::random(64) : null;
        $invitation = AdminInvitation::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $role,
            'municipality_id' => $actor->municipality_id,
            'barangay_id' => $role === Role::BarangayAdmin ? $data['barangay_id'] : null,
            'token_hash' => $token ? hash('sha256', $token) : null,
            'expires_at' => $token ? now()->addHours(config('ligtas.invitation_hours')) : null,
            'invited_by' => $actor->id,
        ]);

        $this->audit($request, 'admin.invitation.created', $invitation);
        if ($token) {
            $this->send($invitation, $token);
        }

        return redirect()->route('municipal.invitations.index')->with('status', $token
            ? 'Invitation sent.' : 'Invitation is awaiting approval from another Municipal Admin.');
    }

    public function approve(Request $request, AdminInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->municipality_id === $request->user()->municipality_id, 404);
        $token = Str::random(64);
        $invitation = DB::transaction(function () use ($request, $invitation, $token): AdminInvitation {
            $locked = AdminInvitation::query()->lockForUpdate()->findOrFail($invitation->id);
            Gate::authorize('approve', $locked);
            $locked->forceFill([
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(config('ligtas.invitation_hours')),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ])->save();

            return $locked;
        });

        $this->audit($request, 'admin.invitation.approved', $invitation);
        $this->send($invitation, $token);

        return redirect()->route('municipal.invitations.index')->with('status', 'Invitation approved and sent.');
    }

    public function resend(Request $request, AdminInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->municipality_id === $request->user()->municipality_id, 404);
        $token = Str::random(64);
        $invitation = DB::transaction(function () use ($invitation, $token): AdminInvitation {
            $locked = AdminInvitation::query()->lockForUpdate()->findOrFail($invitation->id);
            Gate::authorize('resend', $locked);
            $locked->forceFill([
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(config('ligtas.invitation_hours')),
            ])->save();

            return $locked;
        });

        $this->audit($request, 'admin.invitation.resent', $invitation);
        $this->send($invitation, $token);

        return redirect()->route('municipal.invitations.index')->with('status', 'A new invitation link was sent.');
    }

    public function revoke(RevokeAdminInvitationRequest $request, AdminInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->municipality_id === $request->user()->municipality_id, 404);
        $invitation = DB::transaction(function () use ($invitation): AdminInvitation {
            $locked = AdminInvitation::query()->lockForUpdate()->findOrFail($invitation->id);
            Gate::authorize('revoke', $locked);
            $locked->forceFill(['revoked_at' => now(), 'token_hash' => null])->save();

            return $locked;
        });

        $this->audit($request, 'admin.invitation.revoked', $invitation, null, $request->validated('reason'));

        return redirect()->route('municipal.invitations.index')->with('status', 'Invitation revoked.');
    }

    public function show(string $token): View
    {
        $invitation = $this->validInvitation($token);

        return view('pages.auth.accept-invitation', ['invitation' => $invitation, 'token' => $token]);
    }

    public function accept(AcceptAdminInvitationRequest $request, string $token): RedirectResponse
    {
        $invitation = $this->validInvitation($token);

        $user = DB::transaction(function () use ($invitation, $request): User {
            $invitation = AdminInvitation::query()->lockForUpdate()->findOrFail($invitation->id);
            abort_if($invitation->accepted_at !== null || $invitation->revoked_at !== null || $invitation->expires_at?->isPast(), 404);
            abort_if(User::query()->where('email', $invitation->email)->exists(), 404);

            $user = User::query()->create([
                'name' => $invitation->name,
                'email' => $invitation->email,
                'password' => $request->validated('password'),
                'municipality_id' => $invitation->municipality_id,
                'barangay_id' => $invitation->barangay_id,
            ]);
            $user->forceFill([
                'role' => $invitation->role,
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $this->audit($request, 'admin.invitation.accepted', $invitation, $user);
        $this->audit($request, 'admin.account.activated', $invitation, $user);

        return redirect()->to($user->role->homePath());
    }

    private function validInvitation(string $token): AdminInvitation
    {
        $invitation = AdminInvitation::query()->where('token_hash', hash('sha256', $token))->firstOrFail();
        abort_if($invitation->accepted_at !== null || $invitation->revoked_at !== null || $invitation->expires_at === null || $invitation->expires_at->isPast(), 404);

        return $invitation;
    }

    private function send(AdminInvitation $invitation, string $token): void
    {
        $expiration = $invitation->expires_at;
        if ($expiration === null) {
            throw new \LogicException('An invitation must have an expiry before delivery.');
        }

        $url = URL::temporarySignedRoute('invitations.show', $expiration, ['token' => $token]);
        Notification::route('mail', $invitation->email)->notify(new AdminInvitationNotification($invitation->name, $url));
    }

    private function audit(Request $request, string $action, AdminInvitation $invitation, ?User $subject = null, ?string $reason = null): void
    {
        $actor = $request->user();
        AuditEvent::query()->create([
            'actor_id' => $actor?->id,
            'actor_role' => $actor?->role?->value,
            'action' => $action,
            'subject_type' => $subject ? User::class : AdminInvitation::class,
            'subject_id' => $subject ? $subject->id : $invitation->id,
            'after' => $reason === null ? null : ['reason' => $reason],
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
