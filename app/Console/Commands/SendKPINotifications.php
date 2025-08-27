<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\KPIRating;
use App\Models\User;
use App\Models\Factory;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\MonthlyKPIReportNotification;

class SendKPINotifications extends Command
{
    protected $signature = 'notifications:send-kpis {--factory= : Send KPI notifications for specific factory ID} {--user= : Send KPI notifications for specific user ID} {--month= : Month for KPI report (YYYY-MM format, default: current month)} {--test : Test mode - will not send actual emails}';


    protected $description = 'Send monthly KPI rating emails to users';

    public function handle()
    {
        $factoryId = $this->option('factory');
        $userId = $this->option('user');
        $month = $this->option('month') ?? now()->format('Y-m');
        $testMode = $this->option('test');

        if ($testMode) {
            $this->info('🧪 Running in TEST MODE - No emails will be sent');
        }

        if ($factoryId) {
            $this->info("🏭 Processing KPI notifications for Factory ID: {$factoryId}");
        } else {
            $this->info("🌐 Processing KPI notifications for ALL factories");
        }

        $this->info("📊 Sending KPI reports for: {$month}");

        try {
            $startOfMonth = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $endOfMonth = Carbon::createFromFormat('Y-m', $month)->endOfMonth();
        } catch (\Exception $e) {
            $this->error("Invalid month format. Use YYYY-MM format (e.g., 2025-08)");
            return 1;
        }

        $this->sendKPINotifications($factoryId, $userId, $startOfMonth, $endOfMonth, $testMode);

        $this->info("✅ KPI notifications process completed");
        return 0;
    }

    private function sendKPINotifications($factoryId = null, $userId = null, $startOfMonth, $endOfMonth, $testMode = false)
    {
        // Get users who have KPI ratings in the specified month
        $usersWithKPIs = User::whereHas('kpiRatings', function ($query) use ($startOfMonth, $endOfMonth, $factoryId) {
            $query->whereBetween('created_at', [$startOfMonth, $endOfMonth]);
            if ($factoryId) {
                $query->where('factory_id', $factoryId);
            }
        })
            ->when($userId, function ($query, $userId) {
                return $query->where('id', $userId);
            })
            ->when($factoryId, function ($query, $factoryId) {
                return $query->where('factory_id', $factoryId);
            })
            ->with(['factory', 'designation'])
            ->get();

        if ($usersWithKPIs->isEmpty()) {
            $this->info("📋 No users found with KPI ratings for the specified period");
            return;
        }

        $sentCount = 0;
        foreach ($usersWithKPIs as $user) {
            // Get KPI ratings for this user in the specified month
            $kpiRatings = KPIRating::with(['kpi', 'factory'])
                ->where('user_id', $user->id)
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->when($factoryId, function ($query, $factoryId) {
                    return $query->where('factory_id', $factoryId);
                })
                ->orderBy('created_at', 'desc')
                ->get();

            if ($kpiRatings->isEmpty()) continue;

            // Calculate statistics
            $averageRating = $kpiRatings->avg('rating');
            $totalKPIs = $kpiRatings->count();
            $highestRating = $kpiRatings->max('rating');
            $lowestRating = $kpiRatings->min('rating');

            // Group by KPI for better presentation
            $kpisByCategory = $kpiRatings->groupBy('kpi.name');

            try {
                if (!$testMode) {
                    Mail::to($user->email)
                        ->send(new MonthlyKPIReportNotification(
                            $user,
                            $kpiRatings,
                            $kpisByCategory,
                            $averageRating,
                            $totalKPIs,
                            $highestRating,
                            $lowestRating,
                            $startOfMonth->format('F Y')
                        ));
                }

                $factoryInfo = $user->factory ? " (Factory: {$user->factory->name})" : "";
                $this->line("📊 KPI report sent to {$user->email} - {$totalKPIs} KPIs, Avg: " . number_format($averageRating, 2) . "{$factoryInfo}");
                $sentCount++;
            } catch (\Exception $e) {
                $this->error("❌ Failed to send KPI report to {$user->email}: " . $e->getMessage());
                Log::error('KPI notification failed', [
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'factory_id' => $user->factory_id,
                    'month' => $startOfMonth->format('Y-m'),
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("📧 Sent {$sentCount} KPI report notifications");
    }
}
