<?php

namespace App\Models;

use Spatie\Permission\Traits\HasRoles;
use Illuminate\Foundation\Auth\User as Authenticatable;


class User extends Authenticatable
{
    use HasRoles;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'contact_number',
        'department_id',
        'password',
        'is_approver', // New field to indicate if the user can approve tasks
        'designation_id',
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


}
