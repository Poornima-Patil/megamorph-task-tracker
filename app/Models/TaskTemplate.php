<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskTemplate extends Model
{
use HasFactory;

protected $fillable = [
    'name',
    'description',
    'department_id',
    'created_by',
    'acceptable_delay_days',
    'active',
    'start_date',
    'repeat_date',
];

protected $casts = [
    'active' => 'boolean',
    'start_date' => 'date',
    'repeat_date' => 'date',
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
}
