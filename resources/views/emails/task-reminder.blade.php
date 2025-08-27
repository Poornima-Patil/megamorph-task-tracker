{{-- filepath: /Users/poornimapatil/Herd/recurring-tasks-tracker/resources/views/emails/task-reminder.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Task Due Tomorrow</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #fff3cd; padding: 20px; border-radius: 5px; text-align: center; border-left: 4px solid #ffc107; }
        .content { padding: 20px 0; }
        .task-details { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #ffc107; }
        .footer { color: #6c757d; font-size: 12px; text-align: center; margin-top: 30px; border-top: 1px solid #dee2e6; padding-top: 20px; }
        .btn { display: inline-block; background-color: #ffc107; color: #212529; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 10px 0; font-weight: bold; }
        .urgent { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>⏰ Task Due Tomorrow</h2>
        </div>
        
        <div class="content">
            <p>Hello <strong>{{ $assignedUser->first_name }} {{ $assignedUser->last_name }}</strong>,</p>
            
            <p class="urgent">This is a reminder that the following task is due tomorrow:</p>
            
            <div class="task-details">
                <h3>{{ $task->name }}</h3>
                <p><strong>Description:</strong> {{ $task->description ?? 'No description provided' }}</p>
                <p><strong>Due Date:</strong> {{ \Carbon\Carbon::parse($dueDate)->format('F j, Y g:i A') }}</p>
                <p><strong>Priority:</strong> {{ ucfirst($task->priority ?? 'normal') }}</p>
                <p><strong>Status:</strong> {{ $taskOccurrence->status }}</p>
            </div>
            
            <p>Please make sure to complete this task before the due date.</p>
            
            <a href="{{ config('app.url') }}/admin/task-occurrences/{{ $taskOccurrence->id }}/edit" class="btn">
                View Task Details
            </a>
        </div>
        
        <div class="footer">
            <p>This is an automated reminder from the Task Management System.</p>
        </div>
    </div>
</body>
</html>