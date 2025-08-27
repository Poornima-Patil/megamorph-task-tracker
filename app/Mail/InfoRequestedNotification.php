<?php

namespace App\Mail;

use App\Models\TaskOccurrence;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InfoRequestedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $taskOccurrence;
    public $assignedUser;
    public $requestedBy;
    public $requestMessage;

    /**
     * Create a new message instance.
     */
    public function __construct(TaskOccurrence $taskOccurrence, User $assignedUser, User $requestedBy, string $requestMessage = '')
    {
        $this->taskOccurrence = $taskOccurrence;
        $this->assignedUser = $assignedUser;
        $this->requestedBy = $requestedBy;
        $this->requestMessage = $requestMessage;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Information Requested: ' . $this->taskOccurrence->taskTemplate->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.info-requested',
            with: [
                'taskOccurrence' => $this->taskOccurrence,
                'assignedUser' => $this->assignedUser,
                'requestedBy' => $this->requestedBy,
                'task' => $this->taskOccurrence->taskTemplate,
                'requestMessage' => $this->requestMessage,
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
