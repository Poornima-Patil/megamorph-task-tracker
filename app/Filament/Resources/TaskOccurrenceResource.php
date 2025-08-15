<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskOccurrenceResource\Pages;
use App\Filament\Resources\TaskOccurrenceResource\Actions\ApprovalActions; // ✅ Import the actions
use App\Filament\Resources\TaskOccurrenceResource\Actions\SetNextRenewalDateAction;
use App\Models\TaskOccurrence;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Columns\{TextColumn, BadgeColumn};
use Filament\Forms\Components\{Textarea, DatePicker, Select, FileUpload};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Enums\TaskStatusEnum;
use App\Enums\TaskStatusLogStatusEnum;
use App\Filament\Resources\TaskOccurrenceResource\RelationManagers\StatusLogsRelationManager;

class TaskOccurrenceResource extends Resource
{
    protected static ?string $model = TaskOccurrence::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Task Management';
    protected static ?string $label = 'Task Execution';
    protected static ?string $navigationLabel = 'Task Executions';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('task_template_id')
                ->relationship('taskTemplate', 'name')
                ->label('Task')
                ->disabled()
                ->required(),
            Select::make('assigned_to')
                ->label('Assigned To')
                ->options(function () {
                    $user = auth()->user();

                    if ($user->hasRole('Super Admin')) {
                        return \App\Models\User::where('department_id', $user->department_id)->pluck('first_name', 'id');
                    }

                    if ($user->hasRole('Manager')) {
                        return \App\Models\User::where('department_id', $user->department_id)->pluck('first_name', 'id');
                    }

                    return [];
                })
                ->searchable()
                ->preload()
                ->required()
                ->disabled(fn() => !auth()->user()->hasAnyRole(['Super Admin', 'Manager'])),
            DatePicker::make('due_date')
                ->label('Due Date')
                ->disabled()
                ->required(),

            //DateTimePicker::make('completed_at')
            //  ->label('Completed At'),

            Select::make('status')
                ->options(function () {
                    $user = auth()->user();
                    $userRole = $user->getRoleNames()->first();

                    return TaskStatusEnum::getOptionsForRole($userRole); // ✅ This now returns integer values
                })
                ->required(),

            Textarea::make('remarks')
                ->label('Remarks')
                ->rows(3),

            FileUpload::make('proof')
                ->label('Upload Document')
                ->disk('public')
                ->directory('task-proofs')
                ->preserveFilenames()
                ->visibility('private')
                ->enableDownload()
                ->enableOpen()
                ->maxSize(5120)
                ->multiple(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('taskTemplate.name')->label('Task')->searchable(),
                TextColumn::make('assignee.first_name')->label('Assigned To')->sortable(),
                TextColumn::make('due_date')->label('Due Date')->date(),
                TextColumn::make('completed_at')
                    ->label('Completed At')
                    ->dateTime()
                    ->placeholder('Not completed')
                    ->sortable(),
                BadgeColumn::make('status')
                    ->formatStateUsing(fn($state) => $state->getLabel())
                    ->colors([
                        'gray' => TaskStatusEnum::Pending->value,
                        'primary' => TaskStatusEnum::Assigned->value,
                        'info' => TaskStatusEnum::NotStarted->value,
                        'warning' => [TaskStatusEnum::Delayed->value, TaskStatusEnum::OnHold->value, TaskStatusEnum::ApprovalPending->value],
                        'success' => [TaskStatusEnum::Completed->value, TaskStatusEnum::Approved->value, TaskStatusEnum::Finished->value],
                        'danger' => [TaskStatusEnum::Missed->value, TaskStatusEnum::Cancelled->value, TaskStatusEnum::Rejected->value],
                        'secondary' => [TaskStatusEnum::Reassigned->value, TaskStatusEnum::InProgress->value],
                    ])
                    ->sortable(),
                TextColumn::make('approver_email')
                    ->label('Approver')
                    ->getStateUsing(function ($record) {
                        // Safe access to the relationship
                        if (!$record->taskTemplate || !$record->taskTemplate->approval_required) {
                            return null; // This will show the placeholder
                        }
                        return $record->taskTemplate->approver_email;
                    })
                    ->placeholder('No approver set'),
                //->visible(fn($record) => $record->taskTemplate?->approval_required ?? false),
                TextColumn::make('expiry_date')
                    ->label('Expiry Date')
                    ->date()
                    ->visible(function ($record) {
                        return $record && $record->taskTemplate?->is_renewal === true;
                    }),

            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->color('info'), // ✅ Add this to access the view page
                Tables\Actions\EditAction::make(),
                SetNextRenewalDateAction::make(),
                // Approval actions (still visible in table)
                ApprovalActions::approve(),
                ApprovalActions::reject(),
            ])
            ->defaultSort('due_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\TaskOccurrenceResource\RelationManagers\StatusLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTaskOccurrences::route('/'),
            'edit' => Pages\EditTaskOccurrence::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();

        $query = parent::getEloquentQuery()->with('taskTemplate');

        // Super Admin sees all
        if ($user->hasRole('Super Admin')) {
            return $query;
        }

        // Manager sees all task occurrences in their department
        if ($user->hasRole('Manager')) {
            return $query->whereHas('taskTemplate', function ($q) use ($user) {
                $q->where('department_id', $user->department_id);
            });
        }

        // Employee sees only tasks assigned to them
        if ($user->hasRole('Employee')) {
            return $query->where('assigned_to', $user->id);
        }

        // Default: restrict everything
        return $query->whereNull('id');
    }
}
