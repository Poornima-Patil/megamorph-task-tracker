<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaskStatusLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_occurrence_id',
        'changed_by',
        'old_status',
        'new_status',
        'changed_at',
        'assigned_to',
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

}
