<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Models\KPI;
use App\Models\KPIRating;
use App\Models\Department;
use App\Models\Designation;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AuditDashboard extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    public ?string $selected_month = null;
    public ?int $selected_department_id = null;
    public array $department_summary = [];

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static string $view = 'filament.pages.audit-dashboard';
    protected static ?string $title = 'Audit Dashboard';
    protected static ?string $navigationGroup = 'Audit Management';

    public function mount(): void
    {
        $this->selected_month = now()->format('Y-m');

        $currentUser = Auth::user();

        // Auto-select department for Manager role
        if ($currentUser->hasRole('Manager') && $currentUser->department_id) {
            $this->selected_department_id = $currentUser->department_id;
        }

        $this->loadDepartmentData();
        $this->fillForm();
    }

    public function form(Form $form): Form
    {
        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser->hasRole('Super Admin');
        $isManager = $currentUser->hasRole('Manager');

        return $form
            ->schema([
                Forms\Components\Card::make([
                    Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\Select::make('selected_department_id')
                                ->label('Select Department')
                                ->options(function () use ($currentUser, $isSuperAdmin) {
                                    $query = Department::where('factory_id', $currentUser->factory_id);

                                    // If Manager, only show their department
                                    if (!$isSuperAdmin && $currentUser->department_id) {
                                        $query->where('id', $currentUser->department_id);
                                    }

                                    return $query->pluck('name', 'id');
                                })
                                ->placeholder($isSuperAdmin ? 'Select a department...' : 'Your Department')
                                ->reactive()
                                ->afterStateUpdated(fn($state) => $this->loadDepartmentData())
                                ->disabled($isManager && $currentUser->department_id) // Disable for managers
                                ->required(),

                            Forms\Components\DatePicker::make('selected_month')
                                ->label('Select Month')
                                ->format('Y-m')
                                ->displayFormat('F Y')
                                ->default(now()->format('Y-m'))
                                ->reactive()
                                ->afterStateUpdated(fn($state) => $this->loadDepartmentData())
                                ->required(),
                        ]),
                ])->columnSpan('full'),
            ]);
    }

    public function loadDepartmentData()
    {
        if (!$this->selected_month || !$this->selected_department_id) {
            $this->department_summary = [];
            return;
        }

        try {
            $cleanMonth = trim($this->selected_month);
            if (strlen($cleanMonth) > 7) {
                $cleanMonth = substr($cleanMonth, 0, 7);
            }

            $startDate = Carbon::createFromFormat('Y-m', $cleanMonth)->startOfMonth();
            $endDate = Carbon::createFromFormat('Y-m', $cleanMonth)->endOfMonth();
        } catch (\Exception $e) {
            $this->selected_month = now()->format('Y-m');
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        $factoryId = Auth::user()->factory_id;

        // Get department info
        $department = Department::find($this->selected_department_id);
        if (!$department) {
            $this->department_summary = [];
            return;
        }

        // Get all users in the department
        $departmentUsers = User::where('department_id', $this->selected_department_id)
            ->where('factory_id', $factoryId)
            ->with('designation')
            ->get();

        // Get all KPI ratings for this department in the selected month
        $ratings = KPIRating::with(['user', 'kpi.designation'])
            ->whereHas('user', function ($query) use ($factoryId) {
                $query->where('department_id', $this->selected_department_id)
                    ->where('factory_id', $factoryId);
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        // Get KPIs for this department
        $designationIds = $departmentUsers->pluck('designation_id')->unique()->filter();
        $departmentKPIs = KPI::whereIn('designation_id', $designationIds)
            ->where('factory_id', $factoryId)
            ->with('designation')
            ->get();

        // Calculate department summary
        $totalEmployees = $departmentUsers->count();
        $ratedEmployees = $ratings->pluck('user_id')->unique()->count();
        $coveragePercentage = $totalEmployees > 0 ? round(($ratedEmployees / $totalEmployees) * 100, 1) : 0;

        // Calculate KPI summary
        $kpiSummary = $departmentKPIs->map(function ($kpi) use ($ratings) {
            $kpiRatings = $ratings->where('kpi_id', $kpi->id);
            $avgRating = $kpiRatings->count() > 0 ? round($kpiRatings->avg('rating'), 2) : 0;
            $ratedCount = $kpiRatings->count();

            return [
                'kpi_name' => $kpi->name,
                'designation' => $kpi->designation->name ?? 'Unknown',
                'weightage' => $kpi->weightage,
                'avg_rating' => $avgRating,
                'rated_count' => $ratedCount,
                'performance_level' => $this->getPerformanceLevel($avgRating),
            ];
        });

        // Calculate overall department score
        $overallScore = 0;
        if ($ratings->count() > 0) {
            $totalWeightedScore = $ratings->sum(function ($rating) {
                return ($rating->rating * $rating->kpi->weightage) / 100;
            });
            $totalWeightage = $ratings->sum(function ($rating) {
                return $rating->kpi->weightage;
            });
            $overallScore = $totalWeightage > 0 ? round(($totalWeightedScore / $totalWeightage) * 100, 2) : 0;
        }

        // Top and bottom performers
        $userPerformance = $ratings->groupBy('user_id')->map(function ($userRatings) {
            $user = $userRatings->first()->user;
            $userScore = 0;

            if ($userRatings->count() > 0) {
                $totalWeightedScore = $userRatings->sum(function ($rating) {
                    return ($rating->rating * $rating->kpi->weightage) / 100;
                });
                $totalWeightage = $userRatings->sum(function ($rating) {
                    return $rating->kpi->weightage;
                });
                $userScore = $totalWeightage > 0 ? round(($totalWeightedScore / $totalWeightage) * 100, 2) : 0;
            }

            return [
                'name' => $user->first_name . ' ' . $user->last_name,
                'designation' => $user->designation->name ?? 'Unknown',
                'score' => $userScore,
                'kpi_count' => $userRatings->count(),
            ];
        })->sortByDesc('score');

        $this->department_summary = [
            'department_name' => $department->name,
            'month_year' => Carbon::createFromFormat('Y-m', $cleanMonth)->format('F Y'),
            'total_employees' => $totalEmployees,
            'rated_employees' => $ratedEmployees,
            'coverage_percentage' => $coveragePercentage,
            'overall_score' => $overallScore,
            'total_kpis' => $departmentKPIs->count(),
            'total_ratings' => $ratings->count(),
            'kpi_summary' => $kpiSummary->toArray(),
            'top_performers' => $userPerformance->take(5)->values()->toArray(),
            'bottom_performers' => $userPerformance->reverse()->take(3)->values()->toArray(),
            'performance_distribution' => $this->getPerformanceDistribution($userPerformance),
        ];

        $this->fillForm();
    }

    private function getPerformanceLevel($rating): string
    {
        if ($rating >= 90) return 'Excellent';
        if ($rating >= 80) return 'Good';
        if ($rating >= 70) return 'Average';
        if ($rating >= 60) return 'Below Average';
        return 'Poor';
    }

    private function getPerformanceDistribution($userPerformance): array
    {
        $distribution = [
            'Excellent (90-100)' => 0,
            'Good (80-89)' => 0,
            'Average (70-79)' => 0,
            'Below Average (60-69)' => 0,
            'Poor (0-59)' => 0,
        ];

        foreach ($userPerformance as $performance) {
            $score = $performance['score'];
            if ($score >= 90) $distribution['Excellent (90-100)']++;
            elseif ($score >= 80) $distribution['Good (80-89)']++;
            elseif ($score >= 70) $distribution['Average (70-79)']++;
            elseif ($score >= 60) $distribution['Below Average (60-69)']++;
            else $distribution['Poor (0-59)']++;
        }

        return $distribution;
    }

    public function fillForm()
    {
        $this->form->fill([
            'selected_department_id' => $this->selected_department_id,
            'selected_month' => $this->selected_month,
        ]);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        return $user->hasRole('Super Admin') || $user->hasRole('Manager') || $user->hasRole('Auditor');
    }
}
