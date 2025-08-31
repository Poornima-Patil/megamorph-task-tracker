<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\TaskStatusEnum;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Mail;
use App\Mail\TaskAssignedNotification;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;


class TaskOccurrence extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, InteractsWithMedia;

    protected $fillable = [
        'task_template_id',
        'assigned_to',
        'due_date',
        'completed_at',
        'status',
        'remarks',
        'expiry_date', //
        'factory_id',
        'priority_id',
        'paused_by', // User who paused the task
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

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
    public function sendTaskAssignedNotification()
    {
        if ($this->assigned_to && $this->assignee) {
            Mail::to($this->assignee->email)
                ->send(new TaskAssignedNotification($this, $this->assignee));
        }
    }
    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }
}
