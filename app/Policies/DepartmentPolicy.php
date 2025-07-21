<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Department;

class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view department');
    }

    public function view(User $user, Department $department): bool
    {
        return $user->hasPermissionTo('view department');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create department');
    }

    public function update(User $user, Department $department): bool
    {
        return $user->hasPermissionTo('edit department');
    }

    public function delete(User $user, Department $department): bool
    {
        return $user->hasPermissionTo('delete department');
    }

    public function restore(User $user, Department $department): bool
    {
        return $user->hasPermissionTo('delete department');
    }

    public function forceDelete(User $user, Department $department): bool
    {
        return $user->hasPermissionTo('delete department');
    }
}
