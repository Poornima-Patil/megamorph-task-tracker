<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskOccurrenceResource\Actions\ProvideInfoAction;
use App\Filament\Resources\TaskOccurrenceResource\Pages;
use App\Filament\Resources\TaskOccurrenceResource\Actions\ApprovalActions; // ✅ Import the actions
use App\Filament\Resources\TaskOccurrenceResource\Actions\SetNextRenewalDateAction;
use App\Models\TaskOccurrence;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Columns\{TextColumn, BadgeColumn};
use Filament\Forms\Components\{Textarea, DatePicker, Select, FileUpload};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Enums\TaskStatusEnum;
use App\Enums\TaskStatusLogStatusEnum;
use App\Filament\Resources\TaskOccurrenceResource\Actions\RequestInfoAction; // ✅ Import the actions
use App\Mail\TaskAssignedNotification;
use Illuminate\Support\Facades\Mail;

class TaskOccurrenceResource extends Resource
{
    protected static ?string $model = TaskOccurrence::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Task Management';
    protected static ?string $label = 'Task Execution';
    protected static ?string $navigationLabel = 'Task Executions';
    protected static ?string $tenantOwnershipRelationshipName = 'factory';


    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('task_template_id')
                ->relationship('taskTemplate', 'name')
                ->options(
                    \App\Models\TaskTemplate::where('factory_id', auth()->user()->factory_id)
                        ->pluck('name', 'id')
                )
                ->label('Task')
                ->disabled()
                ->required(),
            Select::make('assigned_to')
                ->label('Assigned To')
                ->options(function () {
                    $user = auth()->user();

                    if ($user->hasRole('Super Admin') || $user->hasRole('Manager')) {
                        return \App\Models\User::where('department_id', $user->department_id)
                            ->where('factory_id', $user->factory_id)
                            ->pluck('first_name', 'id');
                    }

                    return [];
                })
                ->searchable()
                ->preload()
                ->required()
                ->disabled(fn() => !auth()->user()->hasAnyRole(['Super Admin', 'Manager']))
                ->afterStateUpdated(function ($state, $old, $record) {
                    // Only send notification if:
                    // 1. The record exists (not creating new)
                    // 2. The assigned_to value actually changed
                    // 3. There's a new assignee
                    if ($record && $state !== $old && $state) {
                        $newAssignee = \App\Models\User::find($state);

                        if ($newAssignee) {
                            // Load the task template relationship
                            $record->load('taskTemplate');

                            // Send notification
                            Mail::to($newAssignee->email)
                                ->send(new TaskAssignedNotification($record, $newAssignee));
                        }
                    }
                }),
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
            Forms\Components\TextInput::make('factory_id')->default(fn() => auth()->user()->factory_id)->hidden()->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('taskTemplate.name')
                    ->label('Task')
                    ->searchable()
                    ->formatStateUsing(function ($state, $record) {
                        $html = '<div>';
                        $html .= '<div class="font-medium text-gray-900 dark:text-white">' . e($state) . '</div>';

                        $tags = $record->taskTemplate?->tags ?? collect();
                        if ($tags->count() > 0) {
                            $html .= '<div class="mt-1.5 flex gap-1 overflow-hidden">';
                            foreach ($tags->take(3) as $tag) {
                                $bgColor = $tag->color ? $tag->color . '15' : 'rgb(243 244 246)';
                                $textColor = $tag->color ?? 'rgb(75 85 99)';
                                $html .= '<span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap flex-shrink-0" style="background-color: ' . $bgColor . '; color: ' . $textColor . '; border-color: ' . $textColor . '30">';
                                $html .= e($tag->name);
                                $html .= '</span>';
                            }
                            if ($tags->count() > 3) {
                                $remaining = $tags->count() - 3;
                                $html .= '<span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-xs font-medium bg-gray-100 text-gray-600 border border-gray-300 whitespace-nowrap flex-shrink-0">';
                                $html .= '+' . $remaining;
                                $html .= '</span>';
                            }
                            $html .= '</div>';
                        }

                        $html .= '</div>';
                        return $html;
                    })
                    ->html(),
                TextColumn::make('assignee.first_name')->label('Assigned To')->sortable()
                ->searchable(),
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
                    ->sortable()
                    ->searchable()
                    ->date()
                    ->visible(function ($record) {
                        return $record && $record->taskTemplate?->is_renewal === true;
                    }),

            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->color('info'),
                    Tables\Actions\EditAction::make(),
                    SetNextRenewalDateAction::make(),

                    // Approval workflow actions
                    ApprovalActions::approve(),
                    RequestInfoAction::request_info(),
                    ProvideInfoAction::provide_info(),
                    ApprovalActions::reject(),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical'),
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


        $query = parent::getEloquentQuery()->with('taskTemplate')
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);



        // Super Admin sees all
        if ($user->hasRole('Super Admin')) {
            return $query;
        }

        $query->where('factory_id', $user->factory_id);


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
