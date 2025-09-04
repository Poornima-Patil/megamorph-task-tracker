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
use App\Services\HelofyService;
use Illuminate\Support\Facades\Log;


class TaskOccurrence extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, InteractsWithMedia;

    protected static function booted()
    {
        // Handle when assigned_to field is updated
        static::updating(function ($taskOccurrence) {
            $original = $taskOccurrence->getOriginal();
            
            // Check if assigned_to field has changed
            if ($taskOccurrence->isDirty('assigned_to')) {
                $oldAssignedTo = $original['assigned_to'] ?? null;
                $newAssignedTo = $taskOccurrence->assigned_to;
                
                Log::info('TaskOccurrence assigned_to field changing', [
                    'task_occurrence_id' => $taskOccurrence->id,
                    'old_assigned_to' => $oldAssignedTo,
                    'new_assigned_to' => $newAssignedTo,
                    'old_status' => $taskOccurrence->getOriginal('status'),
                ]);
                
                // When a task is reassigned, set status to Pending
                if ($newAssignedTo && $oldAssignedTo !== $newAssignedTo) {
                    $oldStatus = $taskOccurrence->getOriginal('status');
                    $taskOccurrence->status = TaskStatusEnum::Pending;
                    
                    Log::info('Setting task status to Pending due to reassignment', [
                        'task_occurrence_id' => $taskOccurrence->id,
                        'old_status' => $oldStatus,
                        'new_status' => TaskStatusEnum::Pending->value,
                    ]);
                }
            }
        });

        // Send notification and log status change after the model has been updated
        static::updated(function ($taskOccurrence) {
            $changes = $taskOccurrence->getChanges();
            
            // Check if assigned_to field was changed
            if (array_key_exists('assigned_to', $changes)) {
                $oldAssignedTo = $taskOccurrence->getOriginal('assigned_to');
                $newAssignedTo = $changes['assigned_to'];
                
                Log::info('TaskOccurrence assigned_to field changed', [
                    'task_occurrence_id' => $taskOccurrence->id,
                    'old_assigned_to' => $oldAssignedTo,
                    'new_assigned_to' => $newAssignedTo,
                ]);
                
                // Log the status change if it was changed due to reassignment
                if (array_key_exists('status', $changes)) {
                    $oldStatus = $taskOccurrence->getOriginal('status');
                    $newStatus = $changes['status'];
                    
                    \App\Models\TaskStatusLog::create([
                        'task_occurrence_id' => $taskOccurrence->id,
                        'changed_by' => auth()->id() ?? 1, // Use current user or system user
                        'old_status' => $oldStatus instanceof TaskStatusEnum ? $oldStatus->value : $oldStatus,
                        'new_status' => $newStatus instanceof TaskStatusEnum ? $newStatus->value : $newStatus,
                        'changed_at' => now(),
                        'assigned_to' => $taskOccurrence->assigned_to,
                        'factory_id' => $taskOccurrence->factory_id,
                        'remarks' => 'Status changed to Pending due to task reassignment',
                    ]);
                    
                    Log::info('TaskStatusLog created for reassignment', [
                        'task_occurrence_id' => $taskOccurrence->id,
                        'old_status' => $oldStatus,
                        'new_status' => $newStatus,
                        'changed_by' => auth()->id() ?? 1,
                    ]);
                }
                
                // Send notification only if there's a new assignee
                if ($newAssignedTo) {
                    // Load the assignee relationship if not already loaded
                    $taskOccurrence->load(['assignee', 'taskTemplate']);
                    
                    // Send the assignment notification
                    $taskOccurrence->sendTaskAssignedNotification();
                }
            }
        });
    }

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
            // Send email notification
            Mail::to($this->assignee->email)
                ->send(new TaskAssignedNotification($this, $this->assignee));

            // Send WhatsApp notification
            $this->sendWhatsAppNotification();
        }
    }

    public function sendWhatsAppNotification()
    {
        if (!$this->assignee || !$this->assignee->contact_number) {
            Log::info('Skipping WhatsApp notification - no assignee or contact number', [
                'task_occurrence_id' => $this->id,
                'assigned_to' => $this->assigned_to,
                'has_contact_number' => $this->assignee ? (bool)$this->assignee->contact_number : false,
            ]);
            return;
        }

        try {
            $helofyService = app(HelofyService::class);
            
            $taskName = $this->taskTemplate->name ?? 'Task';
            $taskDescription = $this->taskTemplate->description ?? 'No description provided';
            $dueDate = $this->due_date ? $this->due_date->format('Y-m-d') : 'Not specified';
            $assigneeName = $this->assignee->name ?? $this->assignee->first_name . ' ' . $this->assignee->last_name;

            // Use the new task assignment notification template
            $result = $helofyService->sendTaskAssignmentNotification(
                $this->assignee->contact_number,
                $assigneeName,
                $taskName,
                $taskDescription,
                $dueDate
            );

            if ($result) {
                Log::info('WhatsApp task assignment notification sent successfully', [
                    'task_occurrence_id' => $this->id,
                    'assignee_name' => $assigneeName,
                    'phone_number' => $this->assignee->contact_number,
                    'task_name' => $taskName,
                    'due_date' => $dueDate,
                ]);
            } else {
                Log::warning('Failed to send WhatsApp task assignment notification', [
                    'task_occurrence_id' => $this->id,
                    'assignee_name' => $assigneeName,
                    'phone_number' => $this->assignee->contact_number,
                    'task_name' => $taskName,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Exception sending WhatsApp task assignment notification', [
                'task_occurrence_id' => $this->id,
                'assignee_name' => $this->assignee->name ?? 'Unknown',
                'error' => $e->getMessage(),
            ]);
        }
    }
    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }
}
