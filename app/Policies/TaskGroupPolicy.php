<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TaskGroup;

class TaskGroupPolicy
{
    public function viewAny(User $user): bool
    {
        //return $user->hasPermissionTo('view task_group');
        return false;
    }

    public function view(User $user, TaskGroup $taskGroup): bool
    {
        return $user->hasPermissionTo('view task_group');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create task_group');
    }

    public function update(User $user, TaskGroup $taskGroup): bool
    {
        return $user->hasPermissionTo('edit task_group');
    }

    public function delete(User $user, TaskGroup $taskGroup): bool
    {
        return $user->hasPermissionTo('delete task_group');
    }

    public function restore(User $user, TaskGroup $taskGroup): bool
    {
        return false;
    }

    public function forceDelete(User $user, TaskGroup $taskGroup): bool
    {
        return false;
    }
}
