<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\TaskStatusEnum;

class TaskOccurrence extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_template_id',
        'assigned_to',
        'due_date',
        'completed_at',
        'status',
        'remarks',
        'expiry_date', //
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'status' => TaskStatusEnum::class, // ✅ Cast to enum - Laravel handles int to enum conversion
        'expiry_date' => 'date',
    ];

    public function taskTemplate()
    {
        return $this->belongsTo(TaskTemplate::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
    public function statusLogs()
    {
        return $this->hasMany(TaskStatusLog::class);
    }

    // Helper method to get status as string for display
    public function getStatusStringAttribute()
    {
        return $this->status->getStringValue();
    }

    // Helper method to get status label
    public function getStatusLabelAttribute()
    {
        return $this->status->getLabel();
    }
}
