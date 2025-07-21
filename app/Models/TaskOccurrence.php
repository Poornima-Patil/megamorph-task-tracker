<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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
];

protected $casts = [
'due_date' => 'date',
'completed_at' => 'datetime',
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
}
