<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>One-Time Task Rejected</title>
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
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            background-color: #dc3545;
            color: white;
            padding: 20px;
            border-radius: 8px 8px 0 0;
            margin: -30px -30px 30px -30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .task-details {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #dc3545;
        }
        .detail-row {
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .label {
            font-weight: bold;
            color: #495057;
            display: inline-block;
            width: 140px;
        }
        .value {
            color: #333;
        }
        .rejection-reason {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }
        .status-badge {
            background-color: #dc3545;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>🚫 One-Time Task Rejected</h1>
    </div>

    <div class="content">
        <p>Hello <strong>{{ $notifyUser->first_name }}</strong>,</p>

        <p>A one-time task has been <strong>rejected</strong> and will not be executed. Please see the details below:</p>

        <div class="task-details">
            <h3 style="margin-top: 0; color: #dc3545;">Task Information</h3>

            <div class="detail-row">
                <span class="label">Task Name:</span>
                <span class="value">{{ $task->name }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Description:</span>
                <span class="value">{{ $task->description ?? 'No description provided' }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Due Date:</span>
                <span class="value">{{ \Carbon\Carbon::parse($dueDate)->format('F j, Y \a\t g:i A') }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Assigned To:</span>
                <span class="value">{{ $assignedUser->first_name }} {{ $assignedUser->last_name }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Department:</span>
                <span class="value">{{ $task->department->name ?? 'Not specified' }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Priority:</span>
                <span class="value">{{ $task->priority->name ?? 'Not specified' }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Created By:</span>
                <span class="value">{{ $task->user->first_name ?? 'Unknown' }} {{ $task->user->last_name ?? '' }}</span>            </div>

            <div class="detail-row">
                <span class="label">Status:</span>
                <span class="value"><span class="status-badge">Rejected</span></span>
            </div>
        </div>

        @if($rejectedReason)
            <div class="rejection-reason">
                <h4 style="margin-top: 0; color: #856404;">📝 Rejection Reason:</h4>
                <p style="margin-bottom: 0; font-style: italic;">"{{ $rejectedReason }}"</p>
            </div>
        @endif

        <p style="margin-top: 30px;">
            @if($notifyUser->id === $task->user_id)
                As the creator of this one-time task, you are being notified that it has been rejected and will not be executed.
            @else
                You are receiving this notification as a Super Admin. The one-time task created by <strong>{{ $notifyUser->first_name ?? 'Unknown' }} {{ $task->user->last_name ?? '' }}</strong> has been rejected.
            @endif
        </p>

        <p>
            If you have any questions about this rejection, please contact the task management team or the person who rejected the task.
        </p>
    </div>

    <div class="footer">
        <p>This is an automated notification from the Recurring Tasks Tracker System.</p>
        <p>Please do not reply to this email.</p>
    </div>
</div>
</body>
</html>
