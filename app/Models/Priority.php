<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Priority extends Model
{
    use HasFactory,softDeletes;

    protected $fillable = [
        'name',
        'factory_id',
    ];

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }
    public function taskTemplates()
    {
        return $this->hasMany(TaskTemplate::class, 'priority_id');
    }
    public function taskOccurrences()
    {
        return $this->hasMany(TaskOccurrence::class, 'priority_id');
    }
}

