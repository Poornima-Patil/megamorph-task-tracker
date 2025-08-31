<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Resumed Notification</title>
    <style>
body {
    font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .email-container {
    background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .header {
    background-color: #10b981;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px 8px 0 0;
            margin: -30px -30px 20px -30px;
        }
        .task-details {
    background-color: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #10b981;
        }
        .detail-row {
    margin: 10px 0;
            display: flex;
            justify-content: space-between;
        }
        .detail-label {
    font-weight: bold;
            color: #666;
            min-width: 120px;
        }
        .detail-value {
    color: #333;
    flex: 1;
    text-align: right;
        }
        .resume-notes {
    background-color: #d1fae5;
            border: 1px solid #6ee7b7;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .action-button {
    display: inline-block;
    background-color: #10b981;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            margin: 20px 0;
            text-align: center;
        }
        .footer {
    text-align: center;
            margin-top: 30px;
            color: #666;
            font-size: 14px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .success-icon {
    font-size: 48px;
            color: #10b981;
            text-align: center;
            margin: 10px 0;
        }
        .priority-badge {
    display: inline-block;
    padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .priority-high { background-color: #fee2e2; color: #991b1b; }
        .priority-medium { background-color: #fef3c7; color: #92400e; }
        .priority-low { background-color: #d1fae5; color: #065f46; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <div class="success-icon">▶️</div>
            <h1>Task Resumed</h1>
            <p>A paused task has been resumed and is now active</p>
        </div>

        <div class="content">
            <p>Hello {{ $assignedUser->name ?? 'Team Member' }},</p>

            <p>This is to inform you that a previously paused task has been resumed and is now ready to continue.</p>

            <div class="task-details">
                <h3>📋 Task Details</h3>
                <div class="detail-row">
                    <span class="detail-label">Task Name:</span>
                    <span class="detail-value">{{ $task->name }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Task ID:</span>
                    <span class="detail-value">#{{ $taskOccurrence->id }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Assigned To:</span>
                    <span class="detail-value">{{ $taskOccurrence->assignedUser->name ?? 'Not Assigned' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Due Date:</span>
                    <span class="detail-value">
                        {{ $dueDate ? \Carbon\Carbon::parse($dueDate)->format('M d, Y - H:i') : 'Not set' }}
                    </span>
                </div>
            @if($task->priority)
                <div class="detail-row">
                    <span class="detail-label">Priority:</span>
                    <span class="detail-value">
                        <span class="priority-badge priority-{{ strtolower($task->priority->name) }}">
                            {{ ucfirst($task->priority->name) }}
                        </span>
                    </span>
                </div>
            @endif
                <div class="detail-row">
                    <span class="detail-label">Resumed At:</span>
                    <span class="detail-value">{{ now()->format('M d, Y - H:i') }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Current Status:</span>
                    <span class="detail-value" style="color: #10b981; font-weight: bold;">Active</span>
                </div>
            </div>

            @if($resumeMessage)
            <div class="resume-notes">
                <h4>📝 Resume Notes:</h4>
                <p>{{ $resumeMessage }}</p>
            </div>
            @endif

            <p><strong>Action Required:</strong> The task is now active and ready to be continued. Please review the task details and proceed with the scheduled work.</p>



            <p>Please ensure you have all necessary resources and information to complete this task. If you encounter any issues or need assistance, contact your supervisor immediately.</p>

            <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

          

        <div class="footer">
            <p>📧 This is an automated notification from {{ config('app.name') }}</p>
            <p>Please do not reply to this email. For support, contact your task coordinator.</p>
            <p style="font-size: 12px; color: #999;">
                Email sent on {{ now()->format('M d, Y \a\t H:i') }}
            </p>
        </div>
    </div>
</body>
</html>
