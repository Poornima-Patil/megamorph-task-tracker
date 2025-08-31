<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TaskTemplate;
use App\Models\TaskOccurrence;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Models\TaskStatusLog;
use App\Enums\TaskStatusEnum;

class GenerateTaskOccurrences extends Command
{
    protected $signature = 'tasks:generate-occurrences {--days=7 : Number of days ahead to generate tasks for} {--factory= : Factory ID to generate tasks for}';
    protected $description = 'Generate task occurrences from templates for the specified number of days ahead';

    public function handle()
    {
        $today = now()->startOfDay();
        $daysAhead = (int) $this->option('days');

        $factory_id = $this->option('factory') ?? null;

        $this->info("🚀 Generating task occurrences for the next {$daysAhead} days...");
        $templates = TaskTemplate::with(['department.hodUser'])
            ->where('active', true)
            ->where('status', TaskStatusEnum::Approved->value)
            ->whereNotNull('start_date')
            ->whereNotNull('repeat_date')
            ->where('is_template', false)
            ->where('factory_id', $factory_id) // Ensure factory context
            ->get();

        Log::info("Loaded templates for generation", [
            'count' => $templates->count(),
            'daysAhead' => $daysAhead,
            'today' => $today,
        ]);

        $totalGenerated = 0;

        foreach ($templates as $template) {
            $generatedForTemplate = 0;

            Log::info("Processing template", [
                'template_id' => $template->id,
                'name' => $template->name,
                'is_renewal' => $template->is_renewal,
                'active' => $template->active,
                'start_date' => $template->start_date,
                'repeat_date' => $template->repeat_date,
                'expiry_date' => $template->expiry_date,
                'renewal_lead_days' => $template->renewal_lead_days ?? null,
            ]);

            // Inside your foreach ($templates as $template) loop in `GenerateTaskOccurrences.php`
            if ($template->is_one_time) {
                $dueDate = $template->repeat_date;
                // Only generate if not already exists
                $exists = $template->taskOccurrences()->where('factory_id', $factory_id)->whereDate('due_date', $dueDate)->exists();
                if (!$exists) {
                    $hodUserId = optional($template->department?->hodUser)->id;
                    if (!$hodUserId) {
                        Log::warning("No HoD found for Department ID: {$template->department_id} for TaskTemplate ID: {$template->id}");
                        continue;
                    }
                    $assignedTo = $template->assigned_to ?? $hodUserId;

                    $task = TaskOccurrence::create([
                        'task_template_id' => $template->id,
                        'assigned_to' => $assignedTo,
                        'due_date' => $dueDate,
                        'status' => TaskStatusEnum::Pending->value,
                        'factory_id' => $template->factory_id,
                        'priority_id' => $template->priority_id,
                        'paused_by'    => null,
                    ]);

                    $task->load('assignee', 'taskTemplate');
                    $task->sendTaskAssignedNotification();

                    TaskStatusLog::create([
                        'task_occurrence_id' => $task->id,
                        'changed_by' => 1, // System user
                        'old_status' => '-',
                        'new_status' => TaskStatusEnum::Pending->value,
                        'changed_at' => now(),
                        'assigned_to' => $task->assigned_to,
                        'factory_id' => $task->factory_id,
                    ]);

                    $generatedForTemplate++;
                    $totalGenerated++;
                }
                // Skip further processing for this template
                continue;
            }

            if ($template->is_renewal) {
                Log::info("Checking renewal template", [
                    'template_id' => $template->id,
                    'expiry_date' => $template->expiry_date,
                    'renewal_lead_days' => $template->renewal_lead_days,
                ]);
                // Handle renewal tasks: generate only one occurrence at expiry - renewal_days_lead
                if ($template->expiry_date !== null  && $template->renewal_lead_days != null) {
                    $occurrenceDate = $template->expiry_date->copy()->subDays($template->renewal_lead_days)->startOfDay();
                    Log::info("Calculated occurrence date for renewal", [
                        'template_id' => $template->id,
                        'occurrence_date' => $occurrenceDate,
                        'range_start' => $today,
                        'range_end' => $today->copy()->addDays($daysAhead - 1),
                    ]);
                    if (!$occurrenceDate->isBetween($today, $today->copy()->addDays($daysAhead - 1))) {
                        Log::warning("Occurrence date out of range for renewal", [
                            'template_id' => $template->id,
                            'occurrence_date' => $occurrenceDate,
                        ]);
                    }
                    if ($occurrenceDate->isBetween($today, $today->copy()->addDays($daysAhead - 1))) {
                        // Check if already exists
                        $exists = $template->taskOccurrences()->whereDate('due_date', $occurrenceDate)->exists();
                        Log::info("Checking if occurrence already exists for renewal", [
                            'template_id' => $template->id,
                            'occurrence_date' => $occurrenceDate,
                            'exists' => $exists,
                        ]);
                        if ($exists) {
                            Log::info("Occurrence already exists for renewal", [
                                'template_id' => $template->id,
                                'occurrence_date' => $occurrenceDate,
                            ]);
                            continue;
                        }
                        $hodUserId = optional($template->department?->hodUser)->id;
                        if (!$hodUserId) {
                            Log::warning("No HoD found for Department ID: {$template->department_id} for TaskTemplate ID: {$template->id}");
                            continue;
                        }
                        $assignedTo = $template->assigned_to ?? $hodUserId;

                        $task = TaskOccurrence::create([
                            'task_template_id' => $template->id,
                            'assigned_to' => $assignedTo,
                            'due_date' => $occurrenceDate,
                            'expiry_date' => $template->expiry_date,
                            'status' => TaskStatusEnum::Pending->value,
                            'factory_id' => $template->factory_id,
                            'priority_id' => $template->priority_id,
                            'paused_by'    => null,

                        ]);

                        $task->load('assignee', 'taskTemplate');
                        $task->sendTaskAssignedNotification();

                        Log::info("Created renewal occurrence", [
                            'task_occurrence_id' => $task->id,
                            'template_id' => $template->id,
                            'assigned_to' => $assignedTo,
                            'due_date' => $occurrenceDate,
                        ]);

                        TaskStatusLog::create([
                            'task_occurrence_id' => $task->id,
                            'changed_by' => 1, // System user
                            'old_status' => '-',
                            'new_status' => TaskStatusEnum::Pending->value,
                            'changed_at' => now(),
                            'assigned_to' => $task->assigned_to,
                            'factory_id' => $task->factory_id,
                        ]);

                        $generatedForTemplate++;
                        $totalGenerated++;
                    }
                } else {
                    Log::warning("Renewal template missing expiry_date or renewal_lead_days", [
                        'template_id' => $template->id,
                        'expiry_date' => $template->expiry_date,
                        'renewal_lead_days' => $template->renewal_lead_days,
                    ]);
                }
            } else {
                // Generate tasks for each day in the specified period for non-renewal tasks
                for ($i = 0; $i < $daysAhead; $i++) {
                    $targetDate = $today->copy()->addDays($i);

                    Log::info("Checking non-renewal template for date", [
                        'template_id' => $template->id,
                        'target_date' => $targetDate,
                    ]);

                    if (!$template->shouldGenerateForDate($targetDate)) {
                        Log::info("Skipping date for non-renewal template (not scheduled or already exists)", [
                            'template_id' => $template->id,
                            'target_date' => $targetDate,
                        ]);
                        continue;
                    }

                    $hodUserId = optional($template->department?->hodUser)->id;
                    if (!$hodUserId) {
                        Log::warning("No HoD found for Department ID: {$template->department_id} for TaskTemplate ID: {$template->id}");
                        continue;
                    }
                    $assignedTo = $template->assigned_to ?? $hodUserId;

                    $task = TaskOccurrence::create([
                        'task_template_id' => $template->id,
                        'assigned_to' => $assignedTo,
                        'due_date' => $targetDate,
                        'status' => TaskStatusEnum::Pending->value,
                        'factory_id' => $template->factory_id,
                        'priority_id' => $template->priority_id,
                        'paused_by'    => null,
                    ]);

                    $task->load('assignee', 'taskTemplate');
                    $task->sendTaskAssignedNotification();

                    Log::info("Created non-renewal occurrence", [
                        'task_occurrence_id' => $task->id,
                        'template_id' => $template->id,
                        'assigned_to' => $assignedTo,
                        'due_date' => $targetDate,
                    ]);

                    TaskStatusLog::create([
                        'task_occurrence_id' => $task->id,
                        'changed_by' => 1, // System user
                        'old_status' => '-',
                        'new_status' => TaskStatusEnum::Pending->value,
                        'changed_at' => now(),
                        'assigned_to' => $task->assigned_to,
                        'factory_id' => $template->factory_id,
                    ]);

                    $generatedForTemplate++;
                    $totalGenerated++;
                }
            }

            if ($generatedForTemplate > 0) {
                Log::info('Generated task occurrences for template', [
                    'template_id' => $template->id,
                    'template_name' => $template->name,
                    'department_id' => $template->department_id,
                    'frequency_days' => $template->getFrequencyDays(),
                    'occurrences_generated' => $generatedForTemplate,
                ]);

                $this->line("  📋 {$template->name}: {$generatedForTemplate} occurrences");
            }
        }

        $this->info("✅ {$totalGenerated} task occurrences generated for the next {$daysAhead} days");
        Log::info("Task occurrence generation complete", [
            'total_generated' => $totalGenerated,
            'daysAhead' => $daysAhead,
        ]);
    }
}
