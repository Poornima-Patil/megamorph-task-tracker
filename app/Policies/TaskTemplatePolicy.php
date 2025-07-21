<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TaskTemplate;

class TaskTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view task_template');
    }

    public function view(User $user, TaskTemplate $taskTemplate): bool
    {
        return $user->hasPermissionTo('view task_template');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create task_template');
    }

    public function update(User $user, TaskTemplate $taskTemplate): bool
    {
        return $user->hasPermissionTo('edit task_template');
    }

    public function delete(User $user, TaskTemplate $taskTemplate): bool
    {
        return $user->hasPermissionTo('delete task_template');
    }

    public function restore(User $user, TaskTemplate $taskTemplate): bool
    {
        return false;
    }

    public function forceDelete(User $user, TaskTemplate $taskTemplate): bool
    {
        return false;
    }
}
