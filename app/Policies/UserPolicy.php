<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;

class UserPolicy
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
    public function view(User $user, User $model): bool
    {
        return $this->viewAny($user)
            && $user->municipality_id === $model->municipality_id
            && in_array($model->role, [Role::BarangayAdmin, Role::MunicipalAdmin], true);
    }

    public function suspend(User $user, User $model): bool
    {
        if (! $this->view($user, $model) || $user->id === $model->id || $model->status !== AccountStatus::Active) {
            return false;
        }

        return $model->role !== Role::MunicipalAdmin
            || User::query()->where('municipality_id', $model->municipality_id)
                ->where('role', Role::MunicipalAdmin->value)
                ->where('status', AccountStatus::Active->value)->count() > 1;
    }

    public function reinstate(User $user, User $model): bool
    {
        return $this->view($user, $model) && $user->id !== $model->id
            && $model->status === AccountStatus::Suspended;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }
}
