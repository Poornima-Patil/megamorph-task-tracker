<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TaskOccurrence;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\TaskReminderNotification;
use App\Mail\TaskOverdueNotification;
use App\Mail\WeeklyTaskSummaryNotification;
use App\Enums\TaskStatusEnum;

class SendTaskNotifications extends Command
{
    protected $signature = 'notifications:send-tasks {--type=all : Type of notification (reminder|overdue|weekly|all)} {--user= : Send notifications for specific user ID} {--test : Test mode - will not send actual emails} {--factory= : Send notifications for specific factory ID}';

    protected $description = 'Send task notification emails to assigned users';

    public function handle()
    {
        $type = $this->option('type');
        $userId = $this->option('user');
        $testMode = $this->option('test');
        $factoryId = $this->option('factory');

        if ($testMode) {
            $this->info('🧪 Running in TEST MODE - No emails will be sent');
        }

        if ($factoryId) {
            $this->info("🏭 Filtering notifications for Factory ID: {$factoryId}");
        } else {
            $this->info("🌐 Processing notifications for ALL factories");
        }

        $this->info("🚀 Starting task notifications process...");

        match ($type) {
            'reminder' => $this->sendReminderNotifications($userId, $testMode, $factoryId),
            'overdue' => $this->sendOverdueNotifications($userId, $testMode, $factoryId),
            'weekly' => $this->sendWeeklyNotifications($userId, $testMode, $factoryId),
            'all' => $this->sendAllNotifications($userId, $testMode, $factoryId),
            default => $this->error("Invalid type. Use: reminder, overdue, weekly, or all")
        };

        $this->info("✅ Task notifications process completed");
    }

    private function sendAllNotifications($userId = null, $testMode = false, $factoryId = null)
    {
        $this->sendReminderNotifications($userId, $testMode, $factoryId);
        $this->sendOverdueNotifications($userId, $testMode, $factoryId);
        $this->sendWeeklyNotifications($userId, $testMode, $factoryId);
    }

    private function sendReminderNotifications($userId = null, $testMode = false, $factoryId = null)
    {
        $this->info("📅 Processing 24-hour reminder notifications...");

        $tomorrow = Carbon::now()->addDay()->startOfDay();
        $tomorrowEnd = $tomorrow->copy()->endOfDay();

        $tasks = TaskOccurrence::with(['taskTemplate', 'assignee'])
            ->whereBetween('due_date', [$tomorrow, $tomorrowEnd])
            ->whereIn('status', [TaskStatusEnum::Pending->value, TaskStatusEnum::InProgress->value])
            ->when($userId, function ($query, $userId) {
                return $query->where('assigned_to', $userId);
            })
            ->when($factoryId, function ($query, $factoryId) {
                return $query->where('factory_id', $factoryId);
            })
            ->get();

        $sentCount = 0;
        foreach ($tasks as $task) {
            if (!$task->assignee) continue;

            try {
                if (!$testMode) {
                    Mail::to($task->assignee->email)
                        ->send(new TaskReminderNotification($task, $task->assignee, 1));
                }

                $this->line("✅ Reminder sent to {$task->assignee->email} for: {$task->taskTemplate->name} (Factory: {$task->factory_id})");
                $sentCount++;
            } catch (\Exception $e) {
                $this->error("❌ Failed to send reminder to {$task->assignee->email}: " . $e->getMessage());
                Log::error('Task reminder notification failed', [
                    'task_id' => $task->id,
                    'user_email' => $task->assignee->email,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("📧 Sent {$sentCount} reminder notifications");
    }

    private function sendOverdueNotifications($userId = null, $testMode = false, $factoryId = null)
    {
        $this->info("⚠️ Processing overdue notifications...");

        $yesterday = Carbon::now()->subDay()->endOfDay();

        $tasks = TaskOccurrence::with(['taskTemplate', 'assignee'])
            ->where('due_date', '<=', $yesterday)
            ->whereIn('status', [TaskStatusEnum::Pending->value, TaskStatusEnum::InProgress->value])
            ->when($userId, function ($query, $userId) {
                return $query->where('assigned_to', $userId);
            })
            ->when($factoryId, function ($query, $factoryId) {
                return $query->where('factory_id', $factoryId);
            })
            ->get();

        $sentCount = 0;
        foreach ($tasks as $task) {
            if (!$task->assignee) continue;

            $daysPastDue = Carbon::now()->diffInDays(Carbon::parse($task->due_date), false);

            try {
                if (!$testMode) {
                    Mail::to($task->assignee->email)
                        ->send(new TaskOverdueNotification($task, $task->assignee, abs($daysPastDue)));
                }

                $this->line("🚨 Overdue notice sent to {$task->assignee->email} for: {$task->taskTemplate->name} ({$daysPastDue} days overdue, Factory: {$task->factory_id})");
                $sentCount++;
            } catch (\Exception $e) {
                $this->error("❌ Failed to send overdue notice to {$task->assignee->email}: " . $e->getMessage());
                Log::error('Task overdue notification failed', [
                    'task_id' => $task->id,
                    'user_email' => $task->assignee->email,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("🚨 Sent {$sentCount} overdue notifications");
    }

    private function sendWeeklyNotifications($userId = null, $testMode = false, $factoryId = null)
    {
        $this->info("📊 Processing weekly task summary notifications...");

        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();

        // Get users who have tasks this week
        $usersWithTasks = User::whereHas('assignedTaskOccurrences', function ($query) use ($startOfWeek, $endOfWeek, $factoryId) {
            $query->whereBetween('due_date', [$startOfWeek, $endOfWeek]);
            if ($factoryId) {
                $query->where('factory_id', $factoryId);
            }
        })
            ->when($userId, function ($query, $userId) {
                return $query->where('id', $userId);
            })
            ->when($factoryId, function ($query, $factoryId) {
                return $query->where('factory_id', $factoryId);
            })
            ->get();

        $sentCount = 0;
        foreach ($usersWithTasks as $user) {
            $weeklyTasks = TaskOccurrence::with(['taskTemplate'])
                ->where('assigned_to', $user->id)
                ->whereBetween('due_date', [$startOfWeek, $endOfWeek])
                ->when($factoryId, function ($query, $factoryId) {
                    return $query->where('factory_id', $factoryId);
                })
                ->orderBy('due_date')
                ->get();

            if ($weeklyTasks->isEmpty()) continue;

            try {
                if (!$testMode) {
                    Mail::to($user->email)
                        ->send(new WeeklyTaskSummaryNotification($user, $weeklyTasks));
                }

                $taskCount = $weeklyTasks->count();
                $this->line("📋 Weekly summary sent to {$user->email} ({$taskCount} tasks)");
                $sentCount++;
            } catch (\Exception $e) {
                $this->error("❌ Failed to send weekly summary to {$user->email}: " . $e->getMessage());
                Log::error('Weekly task summary notification failed', [
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("📊 Sent {$sentCount} weekly summary notifications");
    }
}
