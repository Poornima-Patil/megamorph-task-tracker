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
    protected $signature = 'tasks:generate-occurrences {--days=7 : Number of days ahead to generate tasks for}';
    protected $description = 'Generate task occurrences from templates for the specified number of days ahead';

    public function handle()
    {
        $today = now()->startOfDay();
        $daysAhead = (int) $this->option('days');
        
        $this->info("🚀 Generating task occurrences for the next {$daysAhead} days...");
        
        $templates = TaskTemplate::with(['department.hodUser'])
            ->where('active', true)
            ->whereNotNull('start_date')
            ->whereNotNull('repeat_date')
            ->get();

        $totalGenerated = 0;

        foreach ($templates as $template) {
            $generatedForTemplate = 0;
            
            // Generate tasks for each day in the specified period
            for ($i = 0; $i < $daysAhead; $i++) {
                $targetDate = $today->copy()->addDays($i);
                
                // Check if we should generate a task for this date
                if (!$template->shouldGenerateForDate($targetDate)) {
                    continue;
                }

                // Assign to HoD if available
                $hodUserId = optional($template->department?->hodUser)->id;

                // If no HoD, skip the task and log it
                if (!$hodUserId) {
                    Log::warning("No HoD found for Department ID: {$template->department_id} for TaskTemplate ID: {$template->id}");
                    continue;
                }

                $task = TaskOccurrence::create([
                    'task_template_id' => $template->id,
                    'assigned_to' => $hodUserId,
                    'due_date' => $targetDate,
                    'status' => TaskStatusEnum::Pending->getStringValue(),
                ]);

                TaskStatusLog::create([
                    'task_occurrence_id' => $task->id,
                    'changed_by' => 1, // System user
                    'old_status' => '-',
                    'new_status' => TaskStatusEnum::Pending->getStringValue(),
                    'changed_at' => now(),
                    'assigned_to' => $task->assigned_to,
                ]);
                
                $generatedForTemplate++;
                $totalGenerated++;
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
    }
}
