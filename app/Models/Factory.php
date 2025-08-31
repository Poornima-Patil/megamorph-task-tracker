<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;
use App\Models\User;

class Factory extends Model
{
    use HasFactory,HasRoles,SoftDeletes;

    protected $fillable = ['name', 'slug'];


    public function users(): hasMany
    {
        return $this->hasMany(User::class);
    }
    public function departments(): hasMany
    {
        return $this->hasMany(Department::class);
    }

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class);
    }
    public function kpis(): HasMany
    {
        return $this->hasMany(KPI::class);
    }
    public function kpiRatings(): HasMany
    {
        return $this->hasMany(KPIRating::class);
    }
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }
    public function taskGroups(): HasMany
    {
        return $this->hasMany(TaskGroup::class);

    }

    public function taskOccurrences(): HasMany
    {
        return $this->hasMany(TaskOccurrence::class);
    }

    public function taskTemplates(): HasMany
    {
        return $this->hasMany(TaskTemplate::class);
    }
    public function taskStatusLogs(): HasMany
    {
        return $this->hasMany(TaskStatusLog::class);
    }
    public function priorities(): HasMany
    {
        return $this->hasMany(Priority::class);
    }

}
