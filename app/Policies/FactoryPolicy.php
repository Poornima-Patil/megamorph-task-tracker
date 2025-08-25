<?php

namespace App\Policies;

use App\Models\Factory;
use App\Models\User;

class FactoryPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // return true;
        return $user->hasPermissionTo(permission: 'view factory');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Factory $factory): bool
    {
        // return true;

        return $user->hasPermissionTo(permission: 'view factory');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // return true;

        return $user->hasPermissionTo(permission: 'create factory');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Factory $factory): bool
    {
        // return true;

        return $user->hasPermissionTo(permission: 'edit factory');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Factory $factory): bool
    {
        // return true;

        return $user->hasPermissionTo(permission: 'delete factory');
    }

    public function deleteAny(User $user): bool
    {
        // return true;

        return $user->hasPermissionTo(permission: 'delete factory');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Factory $factory): bool
    {
        //   return true;

        return $user->hasPermissionTo(permission: 'delete factory');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Factory $factory): bool
    {
        return false;
    }
}
