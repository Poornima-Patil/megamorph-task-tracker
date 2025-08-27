{{-- filepath: /Users/poornimapatil/Herd/recurring-tasks-tracker/resources/views/emails/info-provided.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Information Provided</title>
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
            background-color: #d4edda; 
            padding: 20px; 
            border-radius: 5px; 
            text-align: center;
            border-left: 4px solid #28a745;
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
        .provided-info { 
            background-color: #d1f2eb; 
            padding: 15px; 
            border-radius: 5px; 
            margin: 20px 0; 
            border-left: 4px solid #28a745;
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
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 0;
            font-weight: bold;
        }
        .success {
            color: #28a745;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>✅ Additional Information Provided</h2>
        </div>
        
        <div class="content">
            <p>Hello <strong>{{ $notifyUser->first_name }} {{ $notifyUser->last_name }}</strong>,</p>
            
            <p>The requested information has been provided for the following task:</p>
            
            <div class="task-details">
                <h3>{{ $task->name }}</h3>
                <p><strong>Description:</strong> {{ $task->description ?? 'No description provided' }}</p>
                <p><strong>Due Date:</strong> {{ \Carbon\Carbon::parse($dueDate)->format('F j, Y g:i A') }}</p>
              
            </div>

            @if($providedInfo)
            <div class="provided-info">
                <h4>📋 Information Provided:</h4>
                <p>{{ $providedInfo }}</p>
            </div>
            @endif
            
            <p><strong>Information provided by:</strong> {{ $assignedUser->first_name }} {{ $assignedUser->last_name }} 
            
            </p>
            
            <p><strong>Provided on:</strong> {{ now()->format('F j, Y g:i A') }}</p>
            
            <p class="success">✅ You can now review the provided information and take appropriate action on this task.</p>
        
            
            <p>If you need any clarifications, please contact {{ $assignedUser->first_name }} {{ $assignedUser->last_name }} 
               directly at {{ $assignedUser->email }}.</p>
        </div>
        
        <div class="footer">
            <p>This is an automated message from the Task Management System.</p>
            <p>Information provided on {{ now()->format('F j, Y g:i A') }}</p>
        </div>
    </div>
</body>
</html>