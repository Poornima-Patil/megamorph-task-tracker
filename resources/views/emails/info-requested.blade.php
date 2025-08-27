{{-- filepath: /Users/poornimapatil/Herd/recurring-tasks-tracker/resources/views/emails/info-requested.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Information Requested</title>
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
            background-color: #fff3cd; 
            padding: 20px; 
            border-radius: 5px; 
            text-align: center;
            border-left: 4px solid #ffc107;
        }
        .content { 
            padding: 20px 0; 
        }
        .task-details { 
            background-color: #f8f9fa; 
            padding: 15px; 
            border-radius: 5px; 
            margin: 20px 0; 
            border-left: 4px solid #17a2b8;
        }
        .request-message { 
            background-color: #d1ecf1; 
            padding: 15px; 
            border-radius: 5px; 
            margin: 20px 0; 
            border-left: 4px solid #bee5eb;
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
            background-color: #ffc107;
            color: #212529;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 0;
            font-weight: bold;
        }
        .urgent {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>ℹ️ Additional Information Requested</h2>
        </div>
        
        <div class="content">
            <p>Hello <strong>{{ $assignedUser->first_name }} {{ $assignedUser->last_name }}</strong>,</p>
            
            <p>Additional information has been requested for the following task:</p>
            
            <div class="task-details">
                <h3>{{ $task->name }}</h3>
                <p><strong>Description:</strong> {{ $task->description ?? 'No description provided' }}</p>
                <p><strong>Due Date:</strong> {{ \Carbon\Carbon::parse($dueDate)->format('F j, Y g:i A') }}</p>
                <p><strong>Priority:</strong> {{ ucfirst($task->priority ?? 'normal') }}</p>
                @if($task->category)
                    <p><strong>Category:</strong> {{ $task->category }}</p>
                @endif
                <p><strong>Current Status:</strong> {{ $taskOccurrence->status }}</p>
            </div>

            @if($requestMessage)
            <div class="request-message">
                <h4>📝 Request Details:</h4>
                <p>{{ $requestMessage }}</p>
            </div>
            @endif
            
            <p><strong>Requested by:</strong> {{ $requestedBy->first_name }} {{ $requestedBy->last_name }} 
               ({{ $requestedBy->designation->name ?? 'N/A' }})
            </p>
            
            <p class="urgent">⚠️ Please provide the requested information as soon as possible to avoid delays.</p>
            
            <p>If you have any questions about this request, please contact {{ $requestedBy->first_name }} {{ $requestedBy->last_name }} 
               directly at {{ $requestedBy->email }}.</p>
        </div>
        
        <div class="footer">
            <p>This is an automated message from the Task Management System.</p>
            <p>Request sent on {{ now()->format('F j, Y g:i A') }}</p>
        </div>
    </div>
</body>
</html>