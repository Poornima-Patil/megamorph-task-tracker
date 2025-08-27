{{-- filepath: /Users/poornimapatil/Herd/recurring-tasks-tracker/resources/views/emails/weekly-task-summary.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Weekly Task Summary</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
        .container { max-width: 700px; margin: 0 auto; padding: 20px; }
        .header { background-color: #d4edda; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #28a745; }
        .content { padding: 20px 0; }
        .task-item { background-color: #f8f9fa; padding: 10px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #17a2b8; }
        .task-overdue { border-left-color: #dc3545; background-color: #f8d7da; }
        .task-due-soon { border-left-color: #ffc107; background-color: #fff3cd; }
        .footer { color: #6c757d; font-size: 12px; text-align: center; margin-top: 30px; border-top: 1px solid #dee2e6; padding-top: 20px; }
        .summary-stats { display: flex; justify-content: space-around; margin: 20px 0; }
        .stat-box { background-color: #e9ecef; padding: 15px; border-radius: 5px; text-align: center; flex: 1; margin: 0 5px; }
        .overdue { color: #dc3545; font-weight: bold; }
        .due-soon { color: #ffc107; font-weight: bold; }
        .completed { color: #28a745; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>📊 Weekly Task Summary</h2>
            <p>{{ $startOfWeek }} - {{ $endOfWeek }}</p>
        </div>
        
        <div class="content">
            <p>Hello <strong>{{ $user->first_name }} {{ $user->last_name }}</strong>,</p>
            
            <p>Here's your task summary for this week ({{ $taskCount }} tasks total):</p>
            
            @php
                $overdue = $weeklyTasks->filter(function($task) { 
                    $statusValue = $task->status instanceof \App\Enums\TaskStatusEnum ? $task->status->value : $task->status;
                    return \Carbon\Carbon::parse($task->due_date)->isPast() && !in_array($statusValue, ['completed', 'approved']); 
                });
                $dueSoon = $weeklyTasks->filter(function($task) { 
                    $statusValue = $task->status instanceof \App\Enums\TaskStatusEnum ? $task->status->value : $task->status;
                    return \Carbon\Carbon::parse($task->due_date)->between(now(), now()->addDays(2)) && !in_array($statusValue, ['completed', 'approved']); 
                });
                $completed = $weeklyTasks->filter(function($task) { 
                    $statusValue = $task->status instanceof \App\Enums\TaskStatusEnum ? $task->status->value : $task->status;
                    return in_array($statusValue, ['completed', 'approved']); 
                });
            @endphp
            
            <div class="summary-stats">
                <div class="stat-box">
                    <h4 class="overdue">{{ $overdue->count() }}</h4>
                    <p>Overdue</p>
                </div>
                <div class="stat-box">
                    <h4 class="due-soon">{{ $dueSoon->count() }}</h4>
                    <p>Due Soon</p>
                </div>
                <div class="stat-box">
                    <h4 class="completed">{{ $completed->count() }}</h4>
                    <p>Completed</p>
                </div>
            </div>
            
            <h3>📋 Task Details:</h3>
            
            @foreach($weeklyTasks as $task)
                @php
                    $dueDate = \Carbon\Carbon::parse($task->due_date);
                    $statusValue = $task->status instanceof \App\Enums\TaskStatusEnum ? $task->status->value : $task->status;
                    $isOverdue = $dueDate->isPast() && !in_array($statusValue, ['completed', 'approved']);
                    $isDueSoon = $dueDate->between(now(), now()->addDays(2)) && !in_array($statusValue, ['completed', 'approved']);
                    $taskClass = $isOverdue ? 'task-overdue' : ($isDueSoon ? 'task-due-soon' : 'task-item');
                @endphp
                
                <div class="{{ $taskClass }}">
                    <h4>{{ $task->taskTemplate->name }}</h4>
                    <p><strong>Due:</strong> {{ $dueDate->format('F j, Y g:i A') }}
                    @if($isOverdue)
                        <span class="overdue">({{ $dueDate->diffForHumans() }})</span>
                    @elseif($isDueSoon)
                        <span class="due-soon">({{ $dueDate->diffForHumans() }})</span>
                    @endif
                    </p>
                    <p><strong>Status:</strong> {{ ucfirst($statusValue) }}</p>
                    @if($task->taskTemplate->description)
                        <p><strong>Description:</strong> {{ Str::limit($task->taskTemplate->description, 100) }}</p>
                    @endif
                </div>
            @endforeach
            
            <p>Remember to complete your tasks on time to maintain productivity!</p>
        </div>
        
        <div class="footer">
            <p>This is your automated weekly task summary from the Task Management System.</p>
            <p>Generated on {{ now()->format('F j, Y g:i A') }}</p>
        </div>
    </div>
</body>
</html>