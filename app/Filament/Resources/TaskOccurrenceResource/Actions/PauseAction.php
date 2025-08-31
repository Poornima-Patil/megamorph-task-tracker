<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Actions;

use Filament\Tables\Actions\Action;
use App\Enums\TaskStatusEnum;
use App\Models\TaskStatusLog;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\Select;
use App\Mail\TaskPausedNotification;
use App\Mail\TaskResumedNotification;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
class PauseAction
{
    public static function pause(): Action
    {
        return Action::make('pause')
            ->label('Pause Task')
            ->icon('heroicon-o-pause-circle')
            ->color('warning')
            ->size('sm')
            ->form([
                Textarea::make('pause_reason')
                    ->label('Pause Reason')
                    ->placeholder('Please provide a reason for pausing this task...')
                    ->required()
                    ->rows(3)
                    ->helperText('This reason will be logged for tracking purposes.'),
                Select::make('paused_by')
                    ->label('Paused By')
                    ->options(function () {
                        return \App\Models\User::where('factory_id', Auth::user()->factory_id)
                            ->get()
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->placeholder('Select user responsible for pause')
                    ->required()
            ])
            ->action(function (array $data, $record) {
                $oldStatus = $record->status;
                $pausedByUser = \App\Models\User::find($data['paused_by']);
                $pausedByName = $pausedByUser ? $pausedByUser->getFilamentName() : 'Unknown User';

                $record->update([
                    'status' => TaskStatusEnum::Pause->value,
                    'remarks' => $data['pause_reason'],
                    'paused_by' => $data['paused_by'],
                ]);

                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => TaskStatusEnum::Pause->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => Auth::user()->factory_id,
                    'remarks' => $data['pause_reason'] . ' (Paused by: ' . $pausedByName . ')',
                ]);

                // Send email notification to Super Admin
                $superAdmins = \App\Models\User::whereHas('roles', function ($query) {
                    $query->where('name', 'Super Admin');
                })->get();

                    $assignedUser = \App\Models\User::find($record->assigned_to);
                    $pausedByUser = \App\Models\User::find($data['paused_by']);
                if ($assignedUser && $pausedByUser) {
                    $superAdmins = \App\Models\User::whereHas('roles', function ($query) {
                        $query->where('name', 'Super Admin');
                    })->where('factory_id', Auth::user()->factory_id)->get();

                    foreach ($superAdmins as $superAdmin) {
                        Mail::to($superAdmin->email)->send(new TaskPausedNotification(
                            $record,
                            $assignedUser,
                            $pausedByUser,
                            $data['pause_reason']
                        ));
                    }
                }

                Notification::make()
                    ->title('Task Paused')
                    ->body("Task '{$record->taskTemplate->name}' has been paused.")
                    ->warning()
                    ->send();
            })
            ->visible(function ($record) {
                return in_array($record->status, [
                    TaskStatusEnum::InProgress,
                    TaskStatusEnum::Assigned,
                    TaskStatusEnum::NotStarted,
                    TaskStatusEnum::Pending,
                ]);
            })
            ->modalHeading('Pause Task')
            ->modalSubmitActionLabel('Yes, Pause Task');
    }

    public static function resume(): Action
    {
        return Action::make('resume')
            ->label('Resume Task')
            ->icon('heroicon-o-play-circle')
            ->color('success')
            ->size('sm')
            ->form([
                Textarea::make('resume_notes')
                    ->label('Resume Notes')
                    ->placeholder('Optional notes for resuming this task...')
                    ->required()
                    ->rows(2),
            ])
            ->action(function (array $data, $record) {
                $oldStatus = $record->status;

                $record->update([
                    'status' => TaskStatusEnum::Pending->value,
                    'remarks' => $data['resume_notes'] ?? $record->remarks,
                ]);

                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => TaskStatusEnum::Pending->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => Auth::user()->factory_id,
                    'remarks' => $data['resume_notes'] ?? 'Task resumed',
                ]);

                Notification::make()
                    ->title('Task Resumed')
                    ->body("Task '{$record->taskTemplate->name}' has been resumed.")
                    ->success()
                    ->send();

                    $assignedUser = User::find($record->assigned_to);
                // Send email notification to the assigned user
                if ($assignedUser) {
                    Mail::to($assignedUser->email)->send(new TaskResumedNotification(
                        $record,
                        $assignedUser,
                        $data['resume_notes'] ?? 'No additional notes provided.'
                    ));
                }
            })
            ->visible(function ($record) {
                return $record->status === TaskStatusEnum::Pause && Auth::user()->hasRole('Super Admin');
            })
            ->modalHeading('Resume Task')
            ->modalSubmitActionLabel('Yes, Resume Task');
    }
}
