<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TaskOccurrence;
use App\Models\TaskStatusLog;
use App\Enums\TaskStatusEnum;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MarkDelayedTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tasks:mark-delayed {--dry-run : Show what would be updated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark task occurrences as delayed if they are past due date + acceptable delay days';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $today = now()->startOfDay();
        
        if ($isDryRun) {
            $this->info("🔍 DRY RUN MODE - No changes will be made");
        }
        
        $this->info("📅 Checking for delayed tasks as of {$today->format('Y-m-d')}...");

        // Get task occurrences that are not yet completed and might be delayed
        $taskOccurrences = TaskOccurrence::with(['taskTemplate', 'assignee'])
            ->whereNotIn('status', [
                TaskStatusEnum::Completed->getStringValue(),
                TaskStatusEnum::Delayed->getStringValue(),
                TaskStatusEnum::Missed->getStringValue(),
                TaskStatusEnum::Cancelled->getStringValue(),
                TaskStatusEnum::Approved->getStringValue()
            ])
            ->get();

        $delayedCount = 0;
        $checkedCount = 0;

        foreach ($taskOccurrences as $task) {
            $checkedCount++;
            
            // Calculate the deadline (due_date + acceptable_delay_days)
            $acceptableDelayDays = $task->taskTemplate->acceptable_delay_days ?? 0;
            $deadline = Carbon::parse($task->due_date)->addDays($acceptableDelayDays)->endOfDay();
            
            // Check if the task is past the deadline
            if ($today->gt($deadline)) {
                $delayedCount++;
                
                $this->line("  ⚠️  Task ID {$task->id}: '{$task->taskTemplate->name}' assigned to {$task->assignee->first_name} {$task->assignee->last_name}");
                $this->line("     Due: {$task->due_date->format('Y-m-d')} + {$acceptableDelayDays} grace days = Deadline: {$deadline->format('Y-m-d')}");
                $this->line("     Current Status: {$task->status} → Will be marked as: " . TaskStatusEnum::Delayed->getStringValue());
                
                if (!$isDryRun) {
                    // Update the task status
                    $oldStatus = $task->status;
                    $task->update([
                        'status' => TaskStatusEnum::Delayed->getStringValue()
                    ]);

                    // Log the status change
                    TaskStatusLog::create([
                        'task_occurrence_id' => $task->id,
                        'changed_by' => 1, // System user
                        'old_status' => $oldStatus,
                        'new_status' => TaskStatusEnum::Delayed->getStringValue(),
                        'changed_at' => now(),
                        'assigned_to' => $task->assigned_to,
                    ]);

                    // Log the change
                    Log::info('Task marked as delayed', [
                        'task_occurrence_id' => $task->id,
                        'task_template_name' => $task->taskTemplate->name,
                        'assigned_to' => $task->assignee->first_name . ' ' . $task->assignee->last_name,
                        'due_date' => $task->due_date->format('Y-m-d'),
                        'acceptable_delay_days' => $acceptableDelayDays,
                        'deadline' => $deadline->format('Y-m-d'),
                        'old_status' => $oldStatus,
                        'new_status' => TaskStatusEnum::Delayed->getStringValue(),
                    ]);
                }
                
                $this->newLine();
            }
        }

        if ($isDryRun) {
            $this->info("🔍 DRY RUN COMPLETE:");
            $this->info("   📋 {$checkedCount} tasks checked");
            $this->info("   ⚠️  {$delayedCount} tasks would be marked as delayed");
            $this->info("   💡 Run without --dry-run to apply changes");
        } else {
            $this->info("✅ TASK UPDATE COMPLETE:");
            $this->info("   📋 {$checkedCount} tasks checked");
            $this->info("   ⚠️  {$delayedCount} tasks marked as delayed");
        }

        return Command::SUCCESS;
    }
}
