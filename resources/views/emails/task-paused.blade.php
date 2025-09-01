<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Paused Notification</title>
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
            background-color: #f59e0b;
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
            border-left: 4px solid #f59e0b;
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
        .pause-reason {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .action-button {
            display: inline-block;
            background-color: #f59e0b;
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
        .warning-icon {
            font-size: 48px;
            color: #f59e0b;
            text-align: center;
            margin: 10px 0;
        }
    </style>
</head>
<body>
<div class="email-container">
    <div class="header">
        <div class="warning-icon">⚠️</div>
        <h1>Task Paused</h1>
        <p>A task has been paused and requires attention</p>
    </div>

    <div class="content">
        <p>Hello,</p>

        <p>This is to inform you that a task has been paused in the system.</p>

        <div class="task-details">
            <h3>Task Details</h3>
            <div class="detail-row">
                <span class="detail-label">Task Name:</span>
                <span class="detail-value">{{ $task->name }}</span>
            </div>

            <div class="detail-row">
                <span class="detail-label">Due Date:</span>
                <span class="detail-value">{{ $dueDate ? \Carbon\Carbon::parse($dueDate)->format('M d, Y - H:i') : 'Not set' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Paused By:</span>
                <span class="detail-value">{{ $assignedUser?->getFilamentName() ?? 'System' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Dependency To Resolve:</span>
                <span class="detail-value">{{ $pausedUser?->getFilamentName() ?? 'Unassigned' }}</span>
            </div>
        </div>

        @if($pauseMessage)
            <div class="pause-reason">
                <h4>Pause Reason:</h4>
                <p>{{ $pauseMessage }}</p>

            </div>
        @endif

        <p>Please review this task and coordinate with the relevant team members to address the pause reason and resume the task when appropriate.</p>
        <p>If you have any questions or need assistance, please contact your supervisor or the task management team.</p>
    </div>

    <div class="footer">
        <p>This is an automated notification from {{ config('app.name') }}</p>
        <p>Please do not reply to this email.</p>
    </div>
</div>
</body>
</html><?php
