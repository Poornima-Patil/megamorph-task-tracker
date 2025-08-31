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

        // Auto-select first department for Manager and Employee roles
        if (($currentUser->hasRole('Manager') || $currentUser->hasRole('Employee')) && $currentUser->departments->isNotEmpty()) {
            $this->selected_department_id = $currentUser->departments->first()->id;
        }

        $this->loadDepartmentData();
        $this->fillForm();
    }

    public function form(Form $form): Form
    {
        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser->hasRole('Super Admin');
        $isManager = $currentUser->hasRole('Manager');
        $isEmployee = $currentUser->hasRole('Employee');

        return $form
            ->schema([
                Forms\Components\Card::make([
                    Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\Select::make('selected_department_id')
                                ->label('Select Department')
                                ->options(function () use ($currentUser, $isSuperAdmin) {
                                    $query = Department::where('factory_id', $currentUser->factory_id);

                                    // If not Super Admin, only show user's departments
                                    if (!$isSuperAdmin && $currentUser->departments->isNotEmpty()) {
                                        $departmentIds = $currentUser->departments->pluck('id');
                                        $query->whereIn('id', $departmentIds);
                                    }

                                    return $query->pluck('name', 'id');
                                })
                                ->placeholder($isSuperAdmin ? 'Select a department...' : 'Select from your departments')
                                ->reactive()
                                ->afterStateUpdated(fn($state) => $this->loadDepartmentData())
                                ->disabled(false) // Allow selection for managers with multiple departments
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
        $currentUser = Auth::user();
        $isEmployee = $currentUser->hasRole('Employee');

        // Validate that the user has access to this department
        if (!$currentUser->hasRole('Super Admin') && !$currentUser->departments->contains('id', $this->selected_department_id)) {
            $this->department_summary = [];
            return;
        }

        // Get department info
        $department = Department::find($this->selected_department_id);
        if (!$department) {
            $this->department_summary = [];
            return;
        }

        // Get users based on role
        if ($isEmployee) {
            // Employee can only see their own data
            $departmentUsers = User::where('id', $currentUser->id)
                ->where('factory_id', $factoryId)
                ->with('designations') // Changed from 'designation' to 'designations'
                ->get();
        } else {
            // Manager, Auditor, Super Admin can see all users in the selected department
            $departmentUsers = User::whereHas('departments', function ($query) {
                $query->where('department_id', $this->selected_department_id);
            })
                ->where('factory_id', $factoryId)
                ->with('designations') // Changed from 'designation' to 'designations'
                ->get();
        }

        // Get KPI ratings based on role
        $ratingsQuery = KPIRating::with(['user', 'kpi.designation'])
            ->whereHas('user', function ($query) use ($factoryId, $isEmployee, $currentUser) {
                if ($isEmployee) {
                    // Employee can only see their own ratings
                    $query->where('id', $currentUser->id)
                        ->where('factory_id', $factoryId);
                } else {
                    // Others can see all ratings for users in the selected department
                    $query->whereHas('departments', function ($deptQuery) {
                        $deptQuery->where('department_id', $this->selected_department_id);
                    })
                        ->where('factory_id', $factoryId);
                }
            })
            ->whereBetween('created_at', [$startDate, $endDate]);

        $ratings = $ratingsQuery->get();

        // Get KPIs based on role
        if ($isEmployee) {
            // Employee sees only KPIs for their designations
            $designationIds = $currentUser->designations->pluck('id');
        } else {
            // Others see all department KPIs based on users' designations
            $designationIds = collect();
            foreach ($departmentUsers as $user) {
                $designationIds = $designationIds->merge($user->designations->pluck('id'));
            }
            $designationIds = $designationIds->unique()->filter();
        }

        $departmentKPIs = KPI::whereIn('designation_id', $designationIds)
            ->where('factory_id', $factoryId)
            ->with('designation')
            ->get();

        // Calculate summary data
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
                'designation' => $kpi->designation ? $kpi->designation->name : 'Unknown',
                'weightage' => $kpi->weightage,
                'avg_rating' => $avgRating,
                'rated_count' => $ratedCount,
                'performance_level' => $this->getPerformanceLevel($avgRating),
            ];
        });

        // Calculate overall score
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

        // User performance (for Employee, this will only show their own performance)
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

            // Get user's primary designation or first designation
            $primaryDesignation = $user->designations->first();

            return [
                'name' => $user->first_name . ' ' . $user->last_name,
                'designation' => $primaryDesignation ? $primaryDesignation->name : 'Unknown',
                'score' => $userScore,
                'kpi_count' => $userRatings->count(),
            ];
        })->sortByDesc('score');

        // For employees, show different labels
        $departmentLabel = $isEmployee ? 'Your Performance' : $department->name;

        $this->department_summary = [
            'department_name' => $departmentLabel,
            'month_year' => Carbon::createFromFormat('Y-m', $cleanMonth)->format('F Y'),
            'total_employees' => $totalEmployees,
            'rated_employees' => $ratedEmployees,
            'coverage_percentage' => $coveragePercentage,
            'overall_score' => $overallScore,
            'total_kpis' => $departmentKPIs->count(),
            'total_ratings' => $ratings->count(),
            'kpi_summary' => $kpiSummary->toArray(),
            'top_performers' => $userPerformance->take(5)->values()->toArray(),
            'bottom_performers' => $isEmployee ? [] : $userPerformance->reverse()->take(3)->values()->toArray(),
            'performance_distribution' => $this->getPerformanceDistribution($userPerformance),
            'is_employee_view' => $isEmployee,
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
        return $user->hasRole('Super Admin') || $user->hasRole('Manager') || $user->hasRole('Auditor') || $user->hasRole('Employee');
    }
}
