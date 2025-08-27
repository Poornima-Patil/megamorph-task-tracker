{{-- filepath: /Users/poornimapatil/Herd/recurring-tasks-tracker/resources/views/emails/task-assigned.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Task Assigned</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            line-height: 1.6; 
            color: #333; 
            margin: 0; 
            padding: 0; 
        }
        .container { 
            max-width: 600px; 
            margin: 0 auto; 
            padding: 20px; 
        }
        .header { 
            background-color: #f8f9fa; 
            padding: 20px; 
            border-radius: 5px; 
            text-align: center;
        }
        .content { 
            padding: 20px 0; 
        }
        .task-details { 
            background-color: #e9ecef; 
            padding: 15px; 
            border-radius: 5px; 
            margin: 20px 0; 
        }
        .footer { 
            color: #6c757d; 
            font-size: 12px; 
            text-align: center; 
            margin-top: 30px; 
            border-top: 1px solid #dee2e6;
            padding-top: 20px;
        }
        .btn {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🎯 New Task Assigned</h2>
        </div>
        
        <div class="content">
            <p>Hello <strong>{{ $assignedUser->name }}</strong>,</p>

            <p>You have been assigned a new task:</p>
            
            <div class="task-details">
                <h3>{{ $task->name }}</h3>
                <p><strong>Description:</strong> {{ $task->description ?? 'No description provided' }}</p>
                <p><strong>Due Date:</strong> {{ \Carbon\Carbon::parse($dueDate)->format('F j, Y g:i A') }}</p>
            </div>
            
            <p>Please log in to the task management system to view more details and start working on this task.</p>
            
            
            <p>Thank you!</p>
        </div>
        
        <div class="footer">
            <p>This is an automated message from the Task Management System.</p>
            <p>If you have any questions, please contact your supervisor.</p>
        </div>
    </div>
</body>
</html>