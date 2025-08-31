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
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class AuditUserRatings extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    public ?int $department_id = null;
    public array $ratings = [];

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static string $view = 'filament.pages.audit-user-ratings';
    protected static ?string $title = 'Audit User Ratings';
    protected static ?string $navigationGroup = 'Audit Management';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // Department Selection Card - Enhanced styling
                Forms\Components\Card::make([
                    Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\Select::make('department_id')
                                ->label('Select Department')
                                ->placeholder('Choose a department to load KPIs')
                                ->options(
                                    Department::where('factory_id', Auth::user()->factory_id)
                                        ->pluck('name', 'id')
                                )
                                ->reactive()
                                ->afterStateUpdated(fn($state) => $this->loadRatings($state))
                                ->required()
                                ->prefixIcon('heroicon-o-building-office-2')
                                ->extraAttributes([
                                    'class' => 'text-blue-600',
                                ]),

                            // Employee Coverage Status - Enhanced with better colors
                            Forms\Components\Placeholder::make('employee_coverage')
                                ->label('Employee Coverage Status')
                                ->content(function () {
                                    if (!$this->department_id) {
                                        return new \Illuminate\Support\HtmlString(
                                            "<div class='flex items-center gap-2 text-gray-500'>" .
                                                "<svg class='w-5 h-5' fill='none' stroke='currentColor' viewBox='0 0 24 24'>" .
                                                "<path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'></path>" .
                                                "</svg>" .
                                                "<span>Select a department to see employee coverage</span>" .
                                                "</div>"
                                        );
                                    }

                                    $status = $this->getEmployeeCoverageStatus();
                                    $percentage = $status['percentage'];

                                    // Enhanced color logic using primary colors
                                    if ($percentage == 100) {
                                        $colorClass = 'text-primary-700 bg-primary-50 border border-primary-200';
                                        $iconColor = 'text-primary-600';
                                        $icon = "<svg class='w-5 h-5' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'></path></svg>";
                                    } elseif ($percentage >= 80) {
                                        $colorClass = 'text-blue-700 bg-blue-50 border border-blue-200';
                                        $iconColor = 'text-blue-600';
                                        $icon = "<svg class='w-5 h-5' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'></path></svg>";
                                    } elseif ($percentage >= 60) {
                                        $colorClass = 'text-yellow-700 bg-yellow-50 border border-yellow-200';
                                        $iconColor = 'text-yellow-600';
                                        $icon = "<svg class='w-5 h-5' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.82 16.5c-.77.833.19 2.5 1.732 2.5z'></path></svg>";
                                    } else {
                                        $colorClass = 'text-red-700 bg-red-50 border border-red-200';
                                        $iconColor = 'text-red-600';
                                        $icon = "<svg class='w-5 h-5' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'></path></svg>";
                                    }

                                    return new \Illuminate\Support\HtmlString(
                                        "<div class='flex items-center gap-3 p-3 rounded-lg {$colorClass}'>" .
                                            "<div class='{$iconColor}'>{$icon}</div>" .
                                            "<div class='flex-1'>" .
                                            "<div class='font-semibold text-sm'>Coverage: {$status['rated']}/{$status['total']} employees ({$percentage}%)</div>" .
                                            "<div class='text-xs mt-1'>" .
                                            ($status['unrated'] > 0
                                                ? "{$status['unrated']} employees need ratings"
                                                : "All employees covered! 🎉") .
                                            "</div>" .
                                            "</div>" .
                                            "</div>"
                                    );
                                })
                                ->visible(fn($get) => !empty($get('department_id'))),
                        ]),
                ])
                    ->extraAttributes(['class' => 'bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200'])
                    ->columnSpan('full'),

                // KPI Ratings Section - Enhanced styling
                Forms\Components\Section::make('KPI Ratings')
                    ->description('Rate users for each KPI below. Ensure all employees in the department are covered.')
                    ->icon('heroicon-o-star')
                    ->schema([
                        Forms\Components\Repeater::make('ratings')
                            ->label('')
                            ->schema([
                                Forms\Components\Hidden::make('kpi_id'),
                                Forms\Components\Hidden::make('designation_id'),

                                // KPI Header Information - Enhanced with better colors
                                Forms\Components\Section::make()
                                    ->schema([
                                        // KPI Description as content - Only if different from name
                                        Forms\Components\Placeholder::make('kpi_description')
                                            ->label('')
                                            ->content(function ($get) {
                                                $kpiName = $get('kpi_name') ?? 'KPI';
                                                $kpiDescription = $get('kpi_description') ?? null;

                                                // Only show description if it exists and is different from the name
                                                if ($kpiDescription && $kpiDescription !== $kpiName && !empty(trim($kpiDescription))) {
                                                    return new \Illuminate\Support\HtmlString(
                                                        '<div class="mb-4 p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-200">' .
                                                            '<div class="flex items-start gap-3">' .
                                                            '<div class="flex-shrink-0 mt-1">' .
                                                            '<svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                                                            '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>' .
                                                            '</svg>' .
                                                            '</div>' .
                                                            '<div class="flex-1">' .
                                                            '<p class="text-sm text-gray-700 leading-relaxed">' . e($kpiDescription) . '</p>' .
                                                            '</div>' .
                                                            '</div>' .
                                                            '</div>'
                                                    );
                                                }
                                                return '';
                                            })
                                            ->visible(function ($get) {
                                                $kpiName = $get('kpi_name') ?? '';
                                                $kpiDescription = $get('kpi_description') ?? '';
                                                return $kpiDescription && $kpiDescription !== $kpiName && !empty(trim($kpiDescription));
                                            }),

                                        // Remaining columns in a 3-column grid
                                        Forms\Components\Grid::make(3)
                                            ->schema([
                                                Forms\Components\Placeholder::make('weightage')
                                                    ->label('Weightage (%)')
                                                    ->content(function ($get) {
                                                        $weightage = $get('weightage') ?? '0';
                                                        return new \Illuminate\Support\HtmlString(
                                                            '<div class="flex items-center gap-2 p-3 bg-blue-50 rounded-lg border border-blue-200">' .
                                                                '<svg class="w-4 h-4 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                                                                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>' .
                                                                '</svg>' .
                                                                '<div class="font-semibold text-blue-700 text-lg">' . e($weightage) . '%</div>' .
                                                                '</div>'
                                                        );
                                                    }),

                                                Forms\Components\Placeholder::make('designation_name')
                                                    ->label('Designation')
                                                    ->content(function ($get) {
                                                        $designationName = $get('designation_name') ?? 'Designation';
                                                        return new \Illuminate\Support\HtmlString(
                                                            '<div class="flex items-center gap-2 p-3 bg-purple-50 rounded-lg border border-purple-200">' .
                                                                '<svg class="w-4 h-4 text-purple-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                                                                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>' .
                                                                '</svg>' .
                                                                '<div class="font-medium text-purple-700">' . e($designationName) . '</div>' .
                                                                '</div>'
                                                        );
                                                    }),

                                                Forms\Components\Placeholder::make('users_count')
                                                    ->label('Total Ratings')
                                                    ->content(function ($get) {
                                                        $count = count($get('user_ratings') ?: []);
                                                        $colorClass = $count > 0 ? 'text-green-700 bg-green-50 border-green-200' : 'text-gray-600 bg-gray-50 border-gray-200';
                                                        return new \Illuminate\Support\HtmlString(
                                                            '<div class="flex items-center gap-2 p-3 rounded-lg border ' . $colorClass . '">' .
                                                                '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                                                                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>' .
                                                                '</svg>' .
                                                                '<div class="font-semibold">' . $count . ' user(s)</div>' .
                                                                '</div>'
                                                        );
                                                    }),
                                            ]),
                                    ])
                                    ->extraAttributes(['class' => 'bg-gradient-to-r from-slate-50 to-gray-50 border border-slate-200']),

                                // User Ratings - Enhanced with better styling
                                Forms\Components\Repeater::make('user_ratings')
                                    ->label('Employee Ratings')
                                    ->schema([
                                        Forms\Components\Grid::make(4)
                                            ->schema([
                                                Forms\Components\Select::make('user_id')
                                                    ->label('Employee')
                                                    ->placeholder('Select employee')
                                                    ->options(fn($get) => $this->getUsersForDesignation($get('../../designation_id')))
                                                    ->searchable()
                                                    ->required()
                                                    ->prefixIcon('heroicon-o-user')
                                                    ->extraAttributes([
                                                        'class' => 'text-indigo-700',
                                                    ]),

                                                Forms\Components\TextInput::make('rating')
                                                    ->label('Rating')
                                                    ->placeholder('0-100')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->maxValue(100)
                                                    ->suffix('/ 100')
                                                    ->required()
                                                    ->prefixIcon('heroicon-o-star')
                                                    ->extraAttributes([
                                                        'style' => 'text-align: center; font-weight: 700;',
                                                        'class' => 'text-amber-700',
                                                    ]),

                                                Forms\Components\Textarea::make('comments')
                                                    ->label('Comments')
                                                    ->placeholder('Optional feedback or notes')
                                                    ->columnSpan(2)
                                                    ->rows(1)
                                                    ->extraAttributes([
                                                        'class' => 'text-gray-700',
                                                    ]),
                                            ]),
                                    ])
                                    ->addActionLabel('Add Employee Rating') // Removed the ➕ emoji
                                    ->deleteAction(
                                        fn($action) => $action
                                            ->requiresConfirmation()
                                            ->color('danger')
                                            ->icon('heroicon-o-trash')
                                    )
                                    ->addAction(
                                        fn($action) => $action
                                            ->color('primary') // Changed from 'success' to 'primary'
                                            ->icon('heroicon-o-plus')
                                    )
                                    ->addable(true)
                                    ->deletable(true)
                                    ->reorderable(false)
                                    ->defaultItems(0)
                                    ->collapsible()
                                    ->extraAttributes(['class' => 'border-l-4 border-l-primary-400 pl-4 bg-primary-50/30']) // Changed from blue to primary
                                    ->itemLabel(function (array $state): ?string {
                                        if (!empty($state['user_id'])) {
                                            $user = User::find($state['user_id']);
                                            $rating = $state['rating'] ?? 'Unrated';

                                            if ($user) {
                                                $ratingColor = is_numeric($rating) && $rating >= 80 ? '🟢' : (is_numeric($rating) && $rating >= 60 ? '🟡' : '🔴');
                                                return "{$ratingColor} {$user->first_name} {$user->last_name} - {$rating}/100";
                                            }
                                            return '👤 Rating Entry';
                                        }
                                        return '✨ New Rating Entry';
                                    }),
                            ])
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'space-y-6'])
                            ->itemLabel(function (array $state): ?string {
                                $kpiName = $state['kpi_name'] ?? 'KPI';
                                $designationName = $state['designation_name'] ?? 'Designation';
                                $userCount = count($state['user_ratings'] ?? []);

                                $statusEmoji = $userCount > 0 ? '📊' : '⭐';

                                // Show the KPI name in the header (this will be the main title)
                                $shortKpiName = strlen($kpiName) > 80 ? substr($kpiName, 0, 80) . '...' : $kpiName;

                                return "{$statusEmoji} {$shortKpiName} | {$designationName} ({$userCount} ratings)";
                            }),
                    ])
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'bg-gradient-to-br from-white to-slate-50'])
                    ->visible(fn($get) => !empty($get('department_id')) && !empty($this->ratings)),

                // Action Buttons - Enhanced styling
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('submit')
                                ->label('💾 Save All Ratings')
                                ->color('primary') // Changed from 'success' to 'primary'
                                ->icon('heroicon-o-check-circle')
                                ->size('lg')
                                ->action('submit')
                                ->requiresConfirmation()
                                ->modalHeading('🎯 Save All Ratings')
                                ->modalDescription('Are you sure you want to save all the ratings? This will update existing ratings for the selected users and ensure all employees are covered.')
                                ->modalSubmitActionLabel('Yes, Save All')
                                ->extraAttributes([
                                    'class' => 'bg-gradient-to-r from-primary-500 to-primary-600 hover:from-primary-600 hover:to-primary-700 transform transition-all duration-200 hover:scale-105 shadow-lg',
                                ]),
                        ])
                            ->fullWidth()
                            ->alignment('center'),
                    ])
                    ->extraAttributes(['class' => 'bg-gradient-to-r from-primary-50 to-primary-100 border border-primary-200 rounded-xl']) // Changed from green to primary
                    ->visible(fn($get) => !empty($get('department_id')) && !empty($this->ratings)),

                // Empty State - Enhanced
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Placeholder::make('empty_state')
                            ->content(new \Illuminate\Support\HtmlString(
                                '<div class="text-center py-12">' .
                                    '<div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-blue-100 mb-6">' .
                                    '<svg class="h-10 w-10 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H3m2 0h3M9 7h6m-6 4h6m-2 8l.01 0"></path>' .
                                    '</svg>' .
                                    '</div>' .
                                    '<h3 class="text-lg font-semibold text-gray-900 mb-2">Ready to Start Rating!</h3>' .
                                    '<p class="text-gray-600 mb-4">Select a department above to load KPIs and begin the audit process.</p>' .
                                    '<div class="inline-flex items-center gap-2 text-sm text-blue-600 bg-blue-50 px-4 py-2 rounded-full">' .
                                    '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>' .
                                    '</svg>' .
                                    'Tip: Ensure all employees in the department are rated' .
                                    '</div>' .
                                    '</div>'
                            )),
                    ])
                    ->visible(fn($get) => empty($get('department_id')) || empty($this->ratings)),
            ])
            ->columns(1);
    }

    public function loadRatings($departmentId)
    {
        $this->department_id = $departmentId;
        $factoryId = Auth::user()->factory_id;

        // Get users who belong to the selected department
        $usersInDepartment = User::whereHas('departments', function ($query) use ($departmentId) {
                $query->where('departments.id', $departmentId);
            })
            ->where('factory_id', $factoryId)
            ->get();

        // Get all designation IDs that these users have
        $designationIds = collect();
        foreach ($usersInDepartment as $user) {
            $designationIds = $designationIds->merge($user->designations->pluck('id'));
        }
        $designationIds = $designationIds->unique();

        // Get designations and their KPIs
        $designations = Designation::whereIn('id', $designationIds)
            ->where('factory_id', $factoryId)
            ->get();

        $kpis = KPI::whereIn('designation_id', $designations->pluck('id'))
            ->where('factory_id', $factoryId)
            ->with('designation')
            ->get();

        $this->ratings = $kpis->map(function ($kpi) use ($factoryId) {
            $designation = $kpi->designation;

            // Load existing ratings for this KPI
            $existingRatings = KPIRating::where('kpi_id', $kpi->id)
                ->where('factory_id', $factoryId)
                ->with('user')
                ->get();

            $userRatings = $existingRatings->map(function ($rating) {
                return [
                    'user_id' => $rating->user_id,
                    'rating' => $rating->rating,
                    'comments' => $rating->comments,
                ];
            })->toArray();

            // Ensure at least one empty entry if no existing ratings
            if (empty($userRatings)) {
                $userRatings = [
                    [
                        'user_id' => null,
                        'rating' => null,
                        'comments' => null,
                    ]
                ];
            }

            return [
                'kpi_id' => $kpi->id,
                'kpi_name' => $kpi->name,
                'kpi_description' => $kpi->description,
                'weightage' => $kpi->weightage,
                'designation_id' => $designation->id,
                'designation_name' => $designation->name,
                'user_ratings' => $userRatings,
            ];
        })->toArray();

        $this->fillForm();
    }

    public function fillForm()
    {
        $this->form->fill([
            'department_id' => $this->department_id,
            'ratings' => $this->ratings,
        ]);
    }

    public function getUsersForDesignation($designationId)
    {
        if (!$this->department_id || !$designationId) {
            return [];
        }

        // Updated to use many-to-many relationships with proper table references
        return User::whereHas('departments', function ($query) {
                $query->where('departments.id', $this->department_id);
            })
            ->whereHas('designations', function ($query) use ($designationId) {
                $query->where('designations.id', $designationId);
            })
            ->where('factory_id', Auth::user()->factory_id)
            ->orderBy('first_name')
            ->get()
            ->mapWithKeys(function ($user) {
                return [$user->id => $user->first_name . ' ' . $user->last_name . ' (' . $user->email . ')'];
            })
            ->toArray();
    }

    public function submit()
    {
        $data = $this->form->getState();
        $factoryId = Auth::user()->factory_id;

        // Validation: Check if all employees have at least one rating
        $validation = $this->validateAllEmployeesRated($data);
        if (!$validation['valid']) {
            Notification::make()
                ->title('❌ Incomplete Employee Coverage!')
                ->body($validation['message'])
                ->danger()
                ->persistent()
                ->send();
            return;
        }

        $savedCount = 0;

        foreach ($data['ratings'] as $ratingData) {
            if (!empty($ratingData['user_ratings'])) {
                foreach ($ratingData['user_ratings'] as $userRating) {
                    if (!empty($userRating['user_id']) && !empty($userRating['rating'])) {
                        KPIRating::updateOrCreate(
                            [
                                'user_id' => $userRating['user_id'],
                                'kpi_id' => $ratingData['kpi_id'],
                                'factory_id' => $factoryId,
                            ],
                            [
                                'rating' => $userRating['rating'],
                                'comments' => $userRating['comments'] ?? null,
                            ]
                        );
                        $savedCount++;
                    }
                }
            }
        }

        Notification::make()
            ->title('✅ Ratings Saved Successfully!')
            ->body("🎉 Updated {$savedCount} user rating(s). All employees in the department are now covered!")
            ->success()
            ->send();

        // Refresh the form with updated data
        $this->loadRatings($this->department_id);
    }

    private function validateAllEmployeesRated($data): array
    {
        if (!$this->department_id) {
            return ['valid' => false, 'message' => 'No department selected.'];
        }

        $factoryId = Auth::user()->factory_id;

        // Updated to get all employees who belong to this department (many-to-many)
        $allEmployees = User::whereHas('departments', function ($query) {
                $query->where('departments.id', $this->department_id);
            })
            ->where('factory_id', $factoryId)
            ->get();

        if ($allEmployees->isEmpty()) {
            return ['valid' => true, 'message' => 'No employees found in department.'];
        }

        // Collect all user IDs that have ratings in the current form data
        $ratedUserIds = collect();

        foreach ($data['ratings'] as $ratingData) {
            if (!empty($ratingData['user_ratings'])) {
                foreach ($ratingData['user_ratings'] as $userRating) {
                    if (!empty($userRating['user_id']) && !empty($userRating['rating'])) {
                        $ratedUserIds->push($userRating['user_id']);
                    }
                }
            }
        }

        $ratedUserIds = $ratedUserIds->unique();
        $allEmployeeIds = $allEmployees->pluck('id');

        // Find employees without any ratings
        $unratedEmployees = $allEmployees->whereNotIn('id', $ratedUserIds);

        if ($unratedEmployees->isNotEmpty()) {
            $unratedNames = $unratedEmployees->map(function ($user) {
                return $user->first_name . ' ' . $user->last_name;
            })->implode(', ');

            $remainingCount = $unratedEmployees->count();
            $message = "📋 The following {$remainingCount} employees have no KPI ratings: {$unratedNames}. Please ensure all {$allEmployees->count()} employees in the department have at least one KPI rating before submitting.";

            return [
                'valid' => false,
                'message' => $message
            ];
        }

        return [
            'valid' => true,
            'message' => 'All employees have ratings.'
        ];
    }

    public function getEmployeeCoverageStatus(): array
    {
        if (!$this->department_id) {
            return ['total' => 0, 'rated' => 0, 'percentage' => 0];
        }

        $factoryId = Auth::user()->factory_id;

        // Updated to get all employees who belong to this department (many-to-many)
        $allEmployees = User::whereHas('departments', function ($query) {
                $query->where('departments.id', $this->department_id);
            })
            ->where('factory_id', $factoryId)
            ->get();

        // Get employees who have ratings
        $ratedEmployees = KPIRating::where('factory_id', $factoryId)
            ->whereIn('kpi_id', collect($this->ratings)->pluck('kpi_id'))
            ->distinct('user_id')
            ->pluck('user_id');

        $totalEmployees = $allEmployees->count();
        $ratedCount = $ratedEmployees->count();
        $percentage = $totalEmployees > 0 ? round(($ratedCount / $totalEmployees) * 100, 1) : 0;

        return [
            'total' => $totalEmployees,
            'rated' => $ratedCount,
            'percentage' => $percentage,
            'unrated' => $totalEmployees - $ratedCount
        ];
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        return $user->hasRole('Super Admin') || $user->hasRole('Auditor');
    }

    public static function mutateBeforeSave(array $data): array
    {
        $data['factory_id'] = auth()->user()->factory_id;
        return $data;
    }
}
