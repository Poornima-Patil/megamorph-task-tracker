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
    protected $description = 'Mark task occurrences as delayed if they are past due date + acceptable delay days, and mark completed tasks as finished if completed on time';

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

        $this->info("📅 Checking task statuses as of {$today->format('Y-m-d')}...");

        // First, handle completed tasks that should be marked as finished
        $this->handleCompletedTasks($isDryRun);

        // Then, handle delayed tasks
        $this->handleDelayedTasks($isDryRun, $today);

        return Command::SUCCESS;
    }

    private function handleCompletedTasks($isDryRun)
    {
        $this->info("\n🎯 Checking completed tasks that should be marked as finished...");

        // Get tasks that are completed but not yet finished
        $completedTasks = TaskOccurrence::with(['taskTemplate', 'assignee'])
            ->where('status', TaskStatusEnum::Completed->value)
            ->whereNotNull('completed_at')
            ->get();

        $finishedCount = 0;
        $lateCompletedCount = 0;

        foreach ($completedTasks as $task) {
            // Check if task was completed before or on due date
            $completedDate = Carbon::parse($task->completed_at)->startOfDay();
            $dueDate = Carbon::parse($task->due_date)->endOfDay();

            if ($completedDate->lte($dueDate)) {
                // Task completed on time - mark as FINISHED
                $finishedCount++;

                $this->line("  ✅ Task ID {$task->id}: '{$task->taskTemplate->name}' assigned to {$task->assignee->first_name} {$task->assignee->last_name}");
                $this->line("     Completed: {$completedDate->format('Y-m-d')} | Due: {$task->due_date->format('Y-m-d')} | Status: Completed → Finished (On Time)");

                if (!$isDryRun) {
                    $oldStatus = $task->status;
                    $task->update([
                        'status' => TaskStatusEnum::Finished->value
                    ]);

                    // Log the status change
                    TaskStatusLog::create([
                        'task_occurrence_id' => $task->id,
                        'changed_by' => 1, // System user
                        'old_status' => $oldStatus->value,
                        'new_status' => TaskStatusEnum::Finished->value,
                        'changed_at' => now(),
                        'assigned_to' => $task->assigned_to,
                    ]);

                    // Log the change
                    Log::info('Task marked as finished (completed on time)', [
                        'task_occurrence_id' => $task->id,
                        'task_template_name' => $task->taskTemplate->name,
                        'assigned_to' => $task->assignee->first_name . ' ' . $task->assignee->last_name,
                        'due_date' => $task->due_date->format('Y-m-d'),
                        'completed_at' => $task->completed_at->format('Y-m-d H:i:s'),
                        'completed_on_time' => true,
                        'old_status' => TaskStatusEnum::Completed->getLabel(),
                        'new_status' => TaskStatusEnum::Finished->getLabel(),
                    ]);
                }
            } else {
                // Task completed late - keep as COMPLETED or mark as DELAYED
                $lateCompletedCount++;

                $this->line("  ⏰ Task ID {$task->id}: '{$task->taskTemplate->name}' assigned to {$task->assignee->first_name} {$task->assignee->last_name}");
                $this->line("     Completed: {$completedDate->format('Y-m-d')} | Due: {$task->due_date->format('Y-m-d')} | Status: Completed (Late) - Keeping as Completed");

                // Optionally, you could mark late completed tasks as "Delayed" instead:
                // if (!$isDryRun) {
                //     $task->update(['status' => TaskStatusEnum::Delayed->value]);
                // }
            }
        }

        if ($isDryRun) {
            $this->info("   ✅ {$finishedCount} completed tasks would be marked as finished (completed on time)");
            $this->info("   ⏰ {$lateCompletedCount} tasks completed late - will remain as completed");
        } else {
            $this->info("   ✅ {$finishedCount} completed tasks marked as finished (completed on time)");
            $this->info("   ⏰ {$lateCompletedCount} tasks completed late - remaining as completed");
        }
    }

    private function handleDelayedTasks($isDryRun, $today)
    {
        $this->info("\n⏰ Checking for delayed tasks...");

        // Get task occurrences that are not in final states and might be delayed
        $taskOccurrences = TaskOccurrence::with(['taskTemplate', 'assignee'])
            ->whereNotIn('status', [
                TaskStatusEnum::Completed->value,
                TaskStatusEnum::Delayed->value,
                TaskStatusEnum::Missed->value,
                TaskStatusEnum::Cancelled->value,
                TaskStatusEnum::Approved->value,
                TaskStatusEnum::Finished->value, // Also exclude finished tasks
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
                $this->line("     Current Status: {$task->status->getLabel()} → Will be marked as: Delayed");

                if (!$isDryRun) {
                    // Update the task status
                    $oldStatus = $task->status;
                    $task->update([
                        'status' => TaskStatusEnum::Delayed->value
                    ]);

                    // Log the status change
                    TaskStatusLog::create([
                        'task_occurrence_id' => $task->id,
                        'changed_by' => 1, // System user
                        'old_status' => $oldStatus->value,
                        'new_status' => TaskStatusEnum::Delayed->value,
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
                        'old_status' => $oldStatus->getLabel(),
                        'new_status' => TaskStatusEnum::Delayed->getLabel(),
                    ]);
                }

                $this->newLine();
            }
        }

        if ($isDryRun) {
            $this->info("   📋 {$checkedCount} tasks checked for delays");
            $this->info("   ⚠️  {$delayedCount} tasks would be marked as delayed");
            $this->info("   💡 Run without --dry-run to apply changes");
        } else {
            $this->info("   📋 {$checkedCount} tasks checked for delays");
            $this->info("   ⚠️  {$delayedCount} tasks marked as delayed");
        }
    }
}
