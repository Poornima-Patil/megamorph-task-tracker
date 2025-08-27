<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;



class User extends Authenticatable implements FilamentUser, HasName, HasTenants
{
    use HasRoles, SoftDeletes;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'contact_number',
        'department_id',
        'password',
        'is_approver', // New field to indicate if the user can approve tasks
        'designation_id',
        'factory_id',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function designation()
    {
        return $this->belongsTo(\App\Models\Designation::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function getNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }


    /**
     * If the user is assigned as Head of Department.
     */
    public function hodUser()
    {
        return $this->hasOne(Department::class, 'hod_user_id');
    }

    public function assginedTasks()
    {
        return $this->hasMany(TaskOccurrence::class, 'assigned_to');
    }

    public function kpiRatings()
    {
        return $this->hasMany(KPIRating::class);
    }


    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getFilamentName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getTenants(Panel $panel): Collection
    {
        return $this->factory ? collect([$this->factory]) : collect();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->factory_id === $tenant->id;
    }



    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function assignedTaskOccurrences()
    {
        return $this->hasMany(TaskOccurrence::class, 'assigned_to');
    }
}
