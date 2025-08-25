<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;


class TaskStatusLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'task_occurrence_id',
        'changed_by',
        'old_status',
        'new_status',
        'changed_at',
        'assigned_to',
        'factory_id',
        'remarks'
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    /**
     * The task occurrence this log entry belongs to.
     */
    public function taskOccurrence()
    {
        return $this->belongsTo(TaskOccurrence::class);
    }

    /**
     * The user who made the change.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }


    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
}
