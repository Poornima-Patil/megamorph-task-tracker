<?php

namespace App\Policies;

use App\Models\Priority;
use App\Models\User;

class PriorityPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view priority');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Priority $priority): bool
    {
        return $user->hasPermissionTo('view priority');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create priority');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Priority $priority): bool
    {
        return $user->hasPermissionTo('edit priority');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Priority $priority): bool
    {
        // Check permission and ensure priority is not in use
        if (!$user->hasPermissionTo('delete priority')) {
            return false;
        }

        // Don't allow deletion if priority is being used
        return $priority->taskTemplates()->count() === 0;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Priority $priority): bool
    {
        return $user->hasPermissionTo('delete priority');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Priority $priority): bool
    {
        return $user->hasPermissionTo('delete priority');
    }
}
