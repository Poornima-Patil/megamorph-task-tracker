<?php

namespace App\Mail;

use App\Models\TaskOccurrence;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TaskResumedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $taskOccurrence;
    public $assignedUser;
    public $resumeReason;

    /**
     * Create a new message instance.
     */
    public function __construct(TaskOccurrence $taskOccurrence, User $assignedUser, string $resumeReason)
    {
        $this->taskOccurrence = $taskOccurrence;
        $this->assignedUser = $assignedUser;
        $this->resumeReason = $resumeReason;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Resume Task: ' . $this->taskOccurrence->taskTemplate->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.task-resume',
            with: [
                'taskOccurrence' => $this->taskOccurrence,
                'assignedUser' => $this->assignedUser,
                'task' => $this->taskOccurrence->taskTemplate,
                'dueDate' => $this->taskOccurrence->due_date,
                'resumeMessage' => $this->resumeReason,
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
