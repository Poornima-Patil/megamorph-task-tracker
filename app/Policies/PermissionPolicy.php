<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Permission;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view permission');
    }

    public function view(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo('view permission');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create permission');
    }

    public function update(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo('edit permission');
    }

    public function delete(User $user, Permission $permission): bool
    {
        return $user->hasPermissionTo('delete permission');
    }

    public function restore(User $user, Permission $permission): bool
    {
        return false;
    }

    public function forceDelete(User $user, Permission $permission): bool
    {
        return false;
    }
}
