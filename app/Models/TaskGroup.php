<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Factory;
use Illuminate\Database\Eloquent\SoftDeletes;


class TaskGroup extends Model
{
    use SoftDeletes;
    protected $fillable = ['name'];

    public function taskTemplates()
    {
        return $this->belongsToMany(TaskTemplate::class);
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
}
