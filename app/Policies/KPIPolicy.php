<?php

namespace App\Policies;

use App\Models\User;
use App\Models\KPI;

class KPIPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view kpi');
    }

    public function view(User $user, KPI $kpi): bool
    {
        return $user->hasPermissionTo('view kpi');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create kpi');
    }

    public function update(User $user, KPI $kpi): bool
    {
        return $user->hasPermissionTo('edit kpi');
    }

    public function delete(User $user, KPI $kpi): bool
    {
        return $user->hasPermissionTo('delete kpi');
    }

    public function restore(User $user, KPI $kpi): bool
    {
        return false;
    }

    public function forceDelete(User $user, KPI $kpi): bool
    {
        return false;
    }
}
