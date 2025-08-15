<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskGroup extends Model
{
    protected $fillable = ['name'];

    public function taskTemplates()
    {
        return $this->belongsToMany(TaskTemplate::class);
    }
}
