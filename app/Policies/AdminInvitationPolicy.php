<?php

namespace App\Policies;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\AdminInvitation;
use App\Models\User;

class AdminInvitationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === Role::MunicipalAdmin && $user->status === AccountStatus::Active;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, AdminInvitation $adminInvitation): bool
    {
        return $this->viewAny($user) && $user->municipality_id === $adminInvitation->municipality_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function approve(User $user, AdminInvitation $adminInvitation): bool
    {
        return $this->view($user, $adminInvitation)
            && $adminInvitation->role === Role::MunicipalAdmin
            && $adminInvitation->invited_by !== $user->id
            && $adminInvitation->approved_at === null
            && $adminInvitation->accepted_at === null
            && $adminInvitation->revoked_at === null;
    }

    public function resend(User $user, AdminInvitation $adminInvitation): bool
    {
        return $this->view($user, $adminInvitation)
            && $adminInvitation->token_hash !== null
            && $adminInvitation->accepted_at === null
            && $adminInvitation->revoked_at === null;
    }

    public function revoke(User $user, AdminInvitation $adminInvitation): bool
    {
        return $this->view($user, $adminInvitation)
            && $adminInvitation->accepted_at === null
            && $adminInvitation->revoked_at === null;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, AdminInvitation $adminInvitation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, AdminInvitation $adminInvitation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, AdminInvitation $adminInvitation): bool
    {
        return false;
    }
}
