<?php

namespace App\Mail;

use App\Models\TaskOccurrence;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TaskReminderNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $taskOccurrence;
    public $assignedUser;
    public $daysUntilDue;

    public function __construct(TaskOccurrence $taskOccurrence, User $assignedUser, int $daysUntilDue)
    {
        $this->taskOccurrence = $taskOccurrence;
        $this->assignedUser = $assignedUser;
        $this->daysUntilDue = $daysUntilDue;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Task Due Tomorrow: ' . $this->taskOccurrence->taskTemplate->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.task-reminder',
            with: [
                'taskOccurrence' => $this->taskOccurrence,
                'assignedUser' => $this->assignedUser,
                'task' => $this->taskOccurrence->taskTemplate,
                'daysUntilDue' => $this->daysUntilDue,
                'dueDate' => $this->taskOccurrence->due_date,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
