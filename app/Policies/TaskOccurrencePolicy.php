<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TaskOccurrence;

class TaskOccurrencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view task_occurrence');
    }

    public function view(User $user, TaskOccurrence $taskOccurrence): bool
    {
        return $user->hasPermissionTo('view task_occurrence');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create task_occurrence');
    }

    public function update(User $user, TaskOccurrence $taskOccurrence): bool
    {
        return $user->hasPermissionTo('edit task_occurrence');
    }

    public function delete(User $user, TaskOccurrence $taskOccurrence): bool
    {
        return $user->hasPermissionTo('delete task_occurrence');
    }

    public function restore(User $user, TaskOccurrence $taskOccurrence): bool
    {
        return false;
    }

    public function forceDelete(User $user, TaskOccurrence $taskOccurrence): bool
    {
        return false;
    }
}
