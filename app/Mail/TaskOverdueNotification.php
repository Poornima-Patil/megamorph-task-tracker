<?php

namespace App\Mail;

use App\Models\TaskOccurrence;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TaskOverdueNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $taskOccurrence;
    public $assignedUser;
    public $daysPastDue;

    public function __construct(TaskOccurrence $taskOccurrence, User $assignedUser, int $daysPastDue)
    {
        $this->taskOccurrence = $taskOccurrence;
        $this->assignedUser = $assignedUser;
        $this->daysPastDue = $daysPastDue;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'OVERDUE: ' . $this->taskOccurrence->taskTemplate->name . ' - ' . $this->daysPastDue . ' days past due',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.task-overdue',
            with: [
                'taskOccurrence' => $this->taskOccurrence,
                'assignedUser' => $this->assignedUser,
                'task' => $this->taskOccurrence->taskTemplate,
                'daysPastDue' => $this->daysPastDue,
                'dueDate' => $this->taskOccurrence->due_date,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
