<?php

namespace App\Filament\Resources;

use App\Enums\TaskStatusEnum;
use App\Filament\Resources\TaskOccurrenceResource\Actions\PauseAction;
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
use App\Filament\Resources\TaskOccurrenceResource\Actions\RequestInfoAction; // ✅ Import the actions
use App\Mail\TaskAssignedNotification;
use Illuminate\Support\Facades\Mail;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Model;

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
                ->options(function ($get) {
                    $user = auth()->user();
                    $taskTemplateId = $get('task_template_id');

                    if (!$taskTemplateId || !$user->hasAnyRole(['Super Admin', 'Manager'])) {
                        return [];
                    }

                    // Get the task template's department
                    $taskTemplate = \App\Models\TaskTemplate::find($taskTemplateId);
                    if (!$taskTemplate || !$taskTemplate->department_id) {
                        return [];
                    }

                    // For Super Admin, show all users in the task template's department
                    if ($user->hasRole('Super Admin') || $user->hasRole('Manager')) {
                        return \App\Models\User::whereHas('departments', function ($query) use ($taskTemplate) {
                            $query->where('department_id', $taskTemplate->department_id);
                        })
                            ->where('factory_id', $user->factory_id)
                            ->get()
                            ->mapWithKeys(function ($user) {
                                return [$user->id => $user->first_name . ' ' . $user->last_name];
                            })
                            ->toArray();
                    }


                    return [];
                })
                ->searchable()
                ->preload()
                ->required()
                ->reactive()
                ->disabled(fn() => !auth()->user()->hasAnyRole(['Super Admin', 'Manager']))
                ->getOptionLabelUsing(fn ($value): ?string => \App\Models\User::find($value)?->first_name . ' ' . \App\Models\User::find($value)?->last_name)
                ->afterStateUpdated(function ($state, $old, $record) {
                    if ($record && $state !== $old && $state) {
                        $newAssignee = \App\Models\User::find($state);

                        if ($newAssignee) {
                            $record->load('taskTemplate');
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


            SpatieMediaLibraryFileUpload::make('task_proofs')
                ->label('Upload Document')
                ->collection('task-proofs')
                ->multiple()
                ->helperText(function ($get) {
                    $taskTemplateId = $get('task_template_id');
                    if ($taskTemplateId) {
                        $taskTemplate = \App\Models\TaskTemplate::find($taskTemplateId);
                        return $taskTemplate?->required_documents ?? 'No document requirements specified';
                    }
                    return 'Select a task to see document requirements';
                }),

            Select::make('priority_id')
                ->label('Priority')
                ->relationship('priority', 'name')
                ->required()
                ->disabled(fn() => !auth()->user()->hasAnyRole(['Super Admin', 'Manager'])),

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
                        'warning' => [TaskStatusEnum::Delayed->value, TaskStatusEnum::Pause->value, TaskStatusEnum::ApprovalPending->value],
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


                TextColumn::make('uploaded_documents')
                    ->label('Documents')
                    ->getStateUsing(function ($record) {
                        $media = $record->getMedia('task-proofs');

                        if ($media->isEmpty()) {
                            return 'No documents';
                        }

                        $documents = $media->map(function ($mediaItem) {
                            $name = $mediaItem->name ?: pathinfo($mediaItem->file_name, PATHINFO_FILENAME);
                            $url = $mediaItem->getUrl();
                            return '<a href="' . $url . '" target="_blank" class="text-blue-600 hover:text-blue-800 underline decoration-blue-600 hover:decoration-blue-800 transition-colors duration-200">' . e($name) . '</a>';
                        })->implode('<br>');

                        return $documents;
                    })
                    ->html()
                    ->searchable(false)
                    ->sortable(false)
                    ->wrap(),
                TextColumn::make('priority.name')
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(
                        collect(TaskStatusEnum::cases())
                            ->mapWithKeys(fn ($status) => [
                                $status->value => $status->getlabel(),
                            ])
                            ->toArray()
                    )
                    ->label('Status'),
                Tables\Filters\SelectFilter::make('priority.name')
                    ->label('Priority')
                    ->relationship('priority', 'name'),
                Tables\Filters\SelectFilter::make('assigned_to')
                    ->options(
                        \App\Models\User::where('factory_id', auth()->user()->factory_id)
                            ->get()
                            ->mapWithKeys(function ($user) {
                                return [$user->id => $user->first_name . ' ' . $user->last_name];
                            })
                            ->toArray()
                    )
                    ->label('Assigned To')
                    ->searchable(),


                Tables\Filters\Filter::make('due_date')
                    ->label('Due Date')
                    ->form([
                        Forms\Components\Select::make('preset')
                            ->label('Quick Options')
                            ->options([
                                'today' => 'Due Today',
                                'this_week' => 'Due This Week',
                                'next_week' => 'Due Next Week',
                                'overdue' => 'Overdue',
                            ])
                            ->placeholder('Select a preset'),

                        Forms\Components\DatePicker::make('custom_date')
                            ->label('Custom Due Date')
                            ->placeholder('Pick a date'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['preset'] === 'today') {
                            $query->whereDate('due_date', now());
                        } elseif ($data['preset'] === 'this_week') {
                            $query->whereBetween('due_date', [now()->startOfWeek(), now()->endOfWeek()]);
                        } elseif ($data['preset'] === 'next_week') {
                            $query->whereBetween('due_date', [now()->addWeek()->startOfWeek(), now()->addWeek()->endOfWeek()]);
                        } elseif ($data['preset'] === 'overdue') {
                            $query->whereDate('due_date', '<', now())->whereNull('completed_at');
                        }

                        if ($data['custom_date']) {
                            $query->whereDate('due_date', $data['custom_date']);
                        }
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if ($data['preset'] === 'today') {
                            return 'Due Today';
                        }
                        if ($data['preset'] === 'this_week') {
                            return 'Due This Week';
                        }
                        if ($data['preset'] === 'next_week') {
                            return 'Due Next Week';
                        }
                        if ($data['preset'] === 'overdue') {
                            return 'Overdue';
                        }
                        if ($data['custom_date']) {
                            return 'Due on ' . \Carbon\Carbon::parse($data['custom_date'])->format('d M Y');
                        }
                        return null;
                    })




            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->color('info'),
                    Tables\Actions\EditAction::make()
                    ->disabled(fn ($record) => $record->status === TaskStatusEnum::Pause),
                    SetNextRenewalDateAction::make(),

                    // Approval workflow actions
                    ApprovalActions::approve(),
                    RequestInfoAction::request_info(),
                    ProvideInfoAction::provide_info(),
                    ApprovalActions::reject(),
                    ApprovalActions::rejectTask(),
                    PauseAction::pause(),// Add this line
                    PauseAction::resume(),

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
            'view' => Pages\ViewTaskOccurrence::route('/{record}/view'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();


        $query = parent::getEloquentQuery()->with(['taskTemplate', 'assignee', 'media'])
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
            $userDepartmentIds = $user->departments->pluck('id');

            return $query->whereHas('taskTemplate', function ($q) use ($userDepartmentIds, $user) {
                $q->where(function ($subQuery) use ($userDepartmentIds, $user) {
                    $subQuery->whereIn('department_id', $userDepartmentIds)
                        ->orWhere('created_by', $user->id);
                });
            });
        }

        // Employee sees only tasks assigned to them
        if ($user->hasRole('Employee')) {
            return $query->where('assigned_to', $user->id);
        }

        // Default: restrict everything
        return $query->whereNull('id');
    }

    public static function getRecordUrl(string $panel, Model $record, string $page): ?string
    {
        // Redirect to view page when task is paused (instead of edit)
        if ($record->status === TaskStatusEnum::Pause && $page === 'edit') {
            return static::getUrl('view', ['record' => $record], $panel);
        }

        return parent::getRecordUrl($panel, $record, $page);
    }
}
