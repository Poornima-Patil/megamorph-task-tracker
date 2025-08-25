<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Factory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory , SoftDeletes;

    protected $fillable = [
        'name',
        'hod_user_id',
    ];

    /**
     * Get the Head of Department (HoD) user.
     */
    public function hodUser()
    {
        return $this->belongsTo(User::class, 'hod_user_id');
    }

    /**
     * Get all users belonging to this department.
     */
    public function users()
    {
        return $this->hasMany(User::class, 'department_id');
    }

    public function designations()
    {
        return $this->hasMany(Designation::class);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
    public function kpis()
    {
        return $this->hasMany(\App\Models\KPI::class);
    }
}
