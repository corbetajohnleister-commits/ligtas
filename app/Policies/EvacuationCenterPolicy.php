<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\EvacuationCenter;
use App\Models\User;

class EvacuationCenterPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->status === AccountStatus::Active;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EvacuationCenter $evacuationCenter): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->role === Role::BarangayAdmin) {
            return $evacuationCenter->barangay_id === $user->barangay_id;
        }

        return $evacuationCenter->barangay()->where('municipality_id', $user->municipality_id)->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->viewAny($user) && in_array($user->role, [Role::BarangayAdmin, Role::MunicipalAdmin], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EvacuationCenter $evacuationCenter): bool
    {
        return $this->create($user) && $this->view($user, $evacuationCenter);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EvacuationCenter $evacuationCenter): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, EvacuationCenter $evacuationCenter): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, EvacuationCenter $evacuationCenter): bool
    {
        return false;
    }
}
