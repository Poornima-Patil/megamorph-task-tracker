<?php

namespace App\Mail;

use App\Models\TaskOccurrence;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RejectOneTimeTaskNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $taskOccurrence;
    public $assignedUser;
    public $notifyUser;
    public $rejectedReason;

    /**
     * Create a new message instance.
     */
    public function __construct(TaskOccurrence $taskOccurrence, User $assignedUser, User $notifyUser, string $rejectedReason = '')
    {
        $this->taskOccurrence = $taskOccurrence;
        $this->assignedUser = $assignedUser;
        $this->notifyUser = $notifyUser;
        $this->rejectedReason = $rejectedReason;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'One Time Task Rejected: ' . $this->taskOccurrence->taskTemplate->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.reject-onetimetask',
            with: [
                'taskOccurrence' => $this->taskOccurrence,
                'assignedUser' => $this->assignedUser,
                'notifyUser' => $this->notifyUser,
                'task' => $this->taskOccurrence->taskTemplate,
                'rejectedReason' => $this->rejectedReason,
                'dueDate' => $this->taskOccurrence->due_date,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
