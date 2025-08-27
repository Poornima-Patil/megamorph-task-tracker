<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class MonthlyKPIReportNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $kpiRatings;
    public $kpisByCategory;
    public $averageRating;
    public $totalKPIs;
    public $highestRating;
    public $lowestRating;
    public $monthYear;

    public function __construct(
        User $user,
        Collection $kpiRatings,
        Collection $kpisByCategory,
        float $averageRating,
        int $totalKPIs,
        float $highestRating,
        float $lowestRating,
        string $monthYear
    ) {
        $this->user = $user;
        $this->kpiRatings = $kpiRatings;
        $this->kpisByCategory = $kpisByCategory;
        $this->averageRating = $averageRating;
        $this->totalKPIs = $totalKPIs;
        $this->highestRating = $highestRating;
        $this->lowestRating = $lowestRating;
        $this->monthYear = $monthYear;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Monthly KPI Report - {$this->monthYear}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.monthly-kpi-report',
            with: [
                'user' => $this->user,
                'kpiRatings' => $this->kpiRatings,
                'kpisByCategory' => $this->kpisByCategory,
                'averageRating' => $this->averageRating,
                'totalKPIs' => $this->totalKPIs,
                'highestRating' => $this->highestRating,
                'lowestRating' => $this->lowestRating,
                'monthYear' => $this->monthYear,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
