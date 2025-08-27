<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class WeeklyTaskSummaryNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $weeklyTasks;

    public function __construct(User $user, Collection $weeklyTasks)
    {
        $this->user = $user;
        $this->weeklyTasks = $weeklyTasks;
    }

    public function envelope(): Envelope
    {
        $taskCount = $this->weeklyTasks->count();
        return new Envelope(
            subject: "Weekly Task Summary - {$taskCount} tasks this week",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.weekly-task-summary',
            with: [
                'user' => $this->user,
                'weeklyTasks' => $this->weeklyTasks,
                'taskCount' => $this->weeklyTasks->count(),
                'startOfWeek' => now()->startOfWeek()->format('F j'),
                'endOfWeek' => now()->endOfWeek()->format('F j, Y'),
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
