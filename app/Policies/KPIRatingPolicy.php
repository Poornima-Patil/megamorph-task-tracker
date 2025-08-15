<?php

namespace App\Policies;

use App\Models\User;
use App\Models\KPIRating;

class KPIRatingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view kpi_rating');
    }

    public function view(User $user, KPIRating $kpiRating): bool
    {
        return $user->hasPermissionTo('view kpi_rating');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create kpi_rating');
    }

    public function update(User $user, KPIRating $kpiRating): bool
    {
        return $user->hasPermissionTo('edit kpi_rating');
    }

    public function delete(User $user, KPIRating $kpiRating): bool
    {
        return $user->hasPermissionTo('delete kpi_rating');
    }

    public function restore(User $user, KPIRating $kpiRating): bool
    {
        return false;
    }

    public function forceDelete(User $user, KPIRating $kpiRating): bool
    {
        return false;
    }
}
