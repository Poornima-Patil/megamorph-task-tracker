<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\TaskStatusEnum;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaskTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'department_id',
        'created_by',
        'acceptable_delay_days',
        'active',
        'start_date',
        'repeat_date',
        'assigned_to', // Added for task assignment
        'approval_required', // New field for approval requirement
        'approver_email', // New field for approver email
        'expiry_date',
        'is_renewal',
        'status',
        'is_one_time',
        'renewal_lead_days', // New field for renewal lead days
        'is_template',
        'priority_id',
        'required_documents',
        'factory_id',
    ];

    protected $casts = [
        'active' => 'boolean',
        'start_date' => 'date',
        'repeat_date' => 'date',
        'expiry_date' => 'date',
        'is_renewal' => 'boolean',
        'status' => TaskStatusEnum::class,
        'is_one_time' => 'boolean',

    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function taskOccurrences()
    {
        return $this->hasMany(TaskOccurrence::class);
    }

    /**
     * Get the frequency interval in days
     */
    public function getFrequencyDays()
    {
        if (!$this->start_date || !$this->repeat_date) {
            return null;
        }

        return $this->start_date->diffInDays($this->repeat_date);
    }

    /**
     * Check if a task occurrence should be generated for a specific date
     */
    public function shouldGenerateForDate($date)
    {
        $date = \Carbon\Carbon::parse($date)->startOfDay();

        // Check if task is active
        if (!$this->active) {
            return false;
        }

        // Check if we already have an occurrence for this date


        if ($this->is_one_time) {
            // Only generate for start_date, and only if not already exists
            if ($date->ne($this->start_date->startOfDay())) {
                return false;
            }
            return !$this->taskOccurrences()->whereDate('due_date', $date)->exists();
        }

        $exists = $this->taskOccurrences()
            ->whereDate('due_date', $date)
            ->exists();

        if ($exists) {
            return false;
        }

        // Check if today matches the pattern
        return $this->isScheduledForDate($date);
    }

    /**
     * Check if this template should generate a task for a specific date
     */
    public function isScheduledForDate($date)
    {
        $date = \Carbon\Carbon::parse($date)->startOfDay();

        // If date is before start date, return false
        if ($date->lt($this->start_date)) {
            return false;
        }

        $frequencyDays = $this->getFrequencyDays();

        // If no frequency is set, return false
        if ($frequencyDays === null || $frequencyDays <= 0) {
            return false;
        }

        // Calculate days since start date
        $daysSinceStart = $this->start_date->diffInDays($date);

        // For daily tasks (frequency = 1), generate every day after start date
        if ($frequencyDays === 1) {
            return true; // Every day after start date
        }

        // For other frequencies, check if the date falls on the frequency pattern
        return $daysSinceStart % $frequencyDays === 0;
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'task_template_tag');
    }

    // In TaskTemplate model or Filament resource

    public function setRenewalDates()
    {
        if ($this->is_renewal && $this->expiry_date && $this->renewal_lead_days) {
            $this->start_date = now();
            $this->repeat_date = \Carbon\Carbon::parse($this->expiry_date)
                ->subDays($this->renewal_lead_days)
                ->toDateString();

            Log::info('Renewal dates set for task template', [
                'start_date' => $this->start_date,
                'repeat_date' => $this->repeat_date,
            ]);
        }
    }

    public function taskGroups()
    {
        return $this->belongsToMany(TaskGroup::class);
    }


    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }
    public function priority()
    {
        return $this->belongsTo(Priority::class, 'priority_id');
    }
}
