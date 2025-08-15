<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Designation;

class DesignationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view designation');
    }

    public function view(User $user, Designation $designation): bool
    {
        return $user->hasPermissionTo('view designation');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create designation');
    }

    public function update(User $user, Designation $designation): bool
    {
        return $user->hasPermissionTo('edit designation');
    }

    public function delete(User $user, Designation $designation): bool
    {
        return $user->hasPermissionTo('delete designation');
    }

    public function restore(User $user, Designation $designation): bool
    {
        return false;
    }

    public function forceDelete(User $user, Designation $designation): bool
    {
        return false;
    }
}
