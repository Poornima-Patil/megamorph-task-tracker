<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Models\KPIRating;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AuditDashboard extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    public ?string $selected_month = null;
    public ?int $selected_user_id = null;
    public array $audit_data = [];

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static string $view = 'filament.pages.audit-dashboard';
    protected static ?string $title = 'Audit Dashboard';
    protected static ?string $navigationGroup = 'Audit Management';

    public function mount(): void
    {
        $this->selected_month = now()->format('Y-m');

        // If user is not admin, auto-select their own record
        if (!Auth::user()->hasRole('Super Admin') && !Auth::user()->hasRole('Auditor')) {
            $this->selected_user_id = Auth::id();
        }

        $this->loadAuditData();
        $this->fillForm();
    }

    public function form(Form $form): Form
    {
        $currentUser = Auth::user();
        $canViewAll = $currentUser->hasRole('Super Admin') || $currentUser->hasRole('Auditor');

        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('selected_user_id')
                            ->label('Select User')
                            ->options(function () use ($canViewAll) {
                                if ($canViewAll) {
                                    return User::with(['designation', 'department'])
                                        ->get()
                                        ->mapWithKeys(function ($user) {
                                            $label = $user->first_name . ' ' . $user->last_name;
                                            if ($user->department) {
                                                $label .= ' - ' . $user->department->name;
                                            }
                                            if ($user->designation) {
                                                $label .= ' (' . $user->designation->name . ')';
                                            }
                                            return [$user->id => $label];
                                        });
                                } else {
                                    $user = Auth::user();
                                    $label = $user->first_name . ' ' . $user->last_name;
                                    return [$user->id => $label];
                                }
                            })
                            ->searchable($canViewAll)
                            ->placeholder($canViewAll ? 'Select a user...' : 'Your Profile')
                            ->reactive()
                            ->afterStateUpdated(fn ($state) => $this->loadAuditData())
                            ->disabled(!$canViewAll),

                        Forms\Components\DatePicker::make('selected_month')
                            ->label('Select Date')
                            ->format('Y-m')
                            ->displayFormat('F Y')
                            ->default(now()->format('Y-m'))
                            ->reactive()
                            ->afterStateUpdated(fn ($state) => $this->loadAuditData()),
                    ]),
            ]);
    }

    public function loadAuditData()
    {
        if (!$this->selected_month) {
            $this->audit_data = [];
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

        $currentUser = Auth::user();
        $canViewAll = $currentUser->hasRole('Super Admin') || $currentUser->hasRole('Auditor');

        $query = KPIRating::with(['user.designation', 'user.department', 'kpi'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($this->selected_user_id) {
            $query->where('user_id', $this->selected_user_id);
        } elseif (!$canViewAll) {
            $query->where('user_id', $currentUser->id);
        } else {
            $this->audit_data = [];
            return;
        }

        $ratings = $query->get();

        if ($ratings->isEmpty()) {
            $this->audit_data = [];
            return;
        }

        $this->audit_data = $ratings->groupBy('user_id')->map(function ($userRatings) {
            $user = $userRatings->first()->user;
            $kpiData = $userRatings->map(function ($rating) {
                return [
                    'kpi_name' => $rating->kpi->name,
                    'weightage' => $rating->kpi->weightage,
                    'rating' => $rating->rating,
                    'weighted_score' => ($rating->rating * $rating->kpi->weightage) / 100,
                ];
            });

            $totalWeightage = $kpiData->sum('weightage');
            $totalWeightedScore = $kpiData->sum('weighted_score');
            $overallScore = $totalWeightage > 0 ? ($totalWeightedScore / $totalWeightage) * 100 : 0;

            return [
                'user' => $user,
                'kpis' => $kpiData->toArray(),
                'overall_score' => round($overallScore, 2),
                'total_kpis' => $kpiData->count(),
            ];
        })->toArray();

        $this->fillForm();
    }

    public function fillForm()
    {
        $this->form->fill([
            'selected_user_id' => $this->selected_user_id,
            'selected_month' => $this->selected_month,
        ]);
    }
}
