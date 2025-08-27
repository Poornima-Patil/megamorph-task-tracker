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
    protected $signature = 'tasks:mark-delayed {--dry-run : Show what would be updated without making changes} {--factory= : Process tasks for specific factory ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark task occurrences as delayed if they are past due date + acceptable delay days and are not completed on time or already delayed';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $factoryId = $this->option('factory');
        $today = now()->startOfDay();

        if ($isDryRun) {
            $this->info("🔍 DRY RUN MODE - No changes will be made");
        }

        if ($factoryId) {
            $this->info("🏭 Processing tasks for Factory ID: {$factoryId}");
        } else {
            $this->info("🌐 Processing tasks for ALL factories");
        }

        $this->info("📅 Checking task statuses as of {$today->format('Y-m-d')}...");

        // Handle delayed tasks
        $this->handleDelayedTasks($isDryRun, $today, $factoryId);

        return Command::SUCCESS;
    }

    private function handleDelayedTasks($isDryRun, $today, $factoryId = null)
    {
        $this->info("\n⏰ Checking ALL tasks for delayed status (excluding only CompletedOntime and Delayed)...");

        // Get task occurrences that are NOT CompletedOntime and NOT already Delayed
        $taskOccurrences = TaskOccurrence::with(['taskTemplate', 'assignee', 'factory'])
            ->whereNotIn('status', [
                TaskStatusEnum::CompletedOntime->value,  // Exclude CompletedOntime
                TaskStatusEnum::Delayed->value,          // Exclude already Delayed
            ])
            ->when($factoryId, function ($query, $factoryId) {
                return $query->where('factory_id', $factoryId);
            })
            ->get();

        $delayedCount = 0;
        $checkedCount = 0;
        $statusCounts = [];

        foreach ($taskOccurrences as $task) {
            $checkedCount++;

            // Count statuses being checked
            $statusLabel = $task->status->getLabel();
            $statusCounts[$statusLabel] = ($statusCounts[$statusLabel] ?? 0) + 1;

            // Calculate the deadline (due_date + acceptable_delay_days)
            $acceptableDelayDays = $task->taskTemplate->acceptable_delay_days ?? 0;
            $deadline = Carbon::parse($task->due_date)->addDays($acceptableDelayDays)->endOfDay();
            $factoryName = $task->factory ? $task->factory->name : 'N/A';
            $daysPastDeadline = $today->diffInDays($deadline, false); // negative if past deadline

            // Check if the task is past the deadline
            if ($today->gt($deadline)) {
                $delayedCount++;

                $this->line("  ⚠️  Task ID {$task->id}: '{$task->taskTemplate->name}' assigned to {$task->assignee->first_name} {$task->assignee->last_name}");
                $this->line("     Factory: {$factoryName}");
                $this->line("     Due Date: {$task->due_date->format('Y-m-d')}");
                $this->line("     Grace Period: {$acceptableDelayDays} days");
                $this->line("     Deadline: {$deadline->format('Y-m-d')}");
                $this->line("     Days Past Deadline: " . abs($daysPastDeadline));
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
                        'factory_id' => $task->factory_id,
                        'remarks' => "Automatically marked as delayed - past deadline by " . abs($daysPastDeadline) . " days (Grace period: {$acceptableDelayDays} days). Previous status: {$oldStatus->getLabel()}"
                    ]);

                    // Log the change
                    Log::info('Task marked as delayed', [
                        'task_occurrence_id' => $task->id,
                        'task_template_name' => $task->taskTemplate->name,
                        'assigned_to' => $task->assignee->first_name . ' ' . $task->assignee->last_name,
                        'factory_id' => $task->factory_id,
                        'factory_name' => $factoryName,
                        'due_date' => $task->due_date->format('Y-m-d'),
                        'acceptable_delay_days' => $acceptableDelayDays,
                        'deadline' => $deadline->format('Y-m-d'),
                        'days_past_deadline' => abs($daysPastDeadline),
                        'old_status' => $oldStatus->getLabel(),
                        'new_status' => TaskStatusEnum::Delayed->getLabel(),
                        'previous_status_value' => $oldStatus->value,
                    ]);
                }

                $this->newLine();
            } else {
                // Task is still within grace period - show info in verbose mode
                if ($this->getOutput()->isVerbose()) {
                    $daysRemaining = $deadline->diffInDays($today);
                    $this->line("  ✅ Task ID {$task->id} ({$task->status->getLabel()}): Still within grace period ({$daysRemaining} days remaining)");
                }
            }
        }

        $factoryInfo = $factoryId ? " in Factory {$factoryId}" : " across all factories";

        if ($isDryRun) {
            $this->info("   📋 {$checkedCount} tasks checked for delays{$factoryInfo}");
            $this->info("   ⚠️  {$delayedCount} tasks would be marked as delayed{$factoryInfo}");
            $this->info("   💡 Run without --dry-run to apply changes");
            $this->info("   💡 Use -v flag for verbose output to see tasks within grace period");
        } else {
            $this->info("   📋 {$checkedCount} tasks checked for delays{$factoryInfo}");
            $this->info("   ⚠️  {$delayedCount} tasks marked as delayed{$factoryInfo}");
        }

        // Show summary of statuses that were checked
        $this->info("\n📊 Statuses checked for delays:");
        foreach ($statusCounts as $status => $count) {
            $this->line("   - {$status}: {$count} tasks");
        }

        // Show what was excluded
        $this->info("\n🚫 Excluded statuses (not checked for delays):");
        $this->line("   - " . TaskStatusEnum::CompletedOntime->getLabel() . ": Already completed on time");
        $this->line("   - " . TaskStatusEnum::Delayed->getLabel() . ": Already marked as delayed");

        // Show all other statuses that WILL be checked
        $this->info("\n✅ All other statuses are eligible for delay checking, including:");
        $eligibleStatuses = [
            TaskStatusEnum::Pending->getLabel(),
            TaskStatusEnum::Completed->getLabel() . " (late)",
            TaskStatusEnum::Missed->getLabel(),
            TaskStatusEnum::Reassigned->getLabel(),
            TaskStatusEnum::Assigned->getLabel(),
            TaskStatusEnum::Cancelled->getLabel(),
            TaskStatusEnum::Overdue->getLabel(),
            TaskStatusEnum::InProgress->getLabel(),
            TaskStatusEnum::NotStarted->getLabel(),
            TaskStatusEnum::OnHold->getLabel(),
            TaskStatusEnum::Approved->getLabel(),
            TaskStatusEnum::Rejected->getLabel(),
            TaskStatusEnum::ApprovalPending->getLabel(),
            TaskStatusEnum::Finished->getLabel(),
            TaskStatusEnum::UPDATE_RENEWAL->getLabel(),
            TaskStatusEnum::INFOREQUESTED->getLabel(),
            TaskStatusEnum::INFOPROVIDED->getLabel(),
        ];

        foreach ($eligibleStatuses as $status) {
            $this->line("   - {$status}");
        }
    }
}
