<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Actions;

use Filament\Tables\Actions\Action;
use App\Enums\TaskStatusEnum;
use App\Models\TaskStatusLog;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
class ApprovalActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->size('sm')
            ->form([
                Textarea::make('approval_remarks')
                    ->label('Approval Comments')
                    ->placeholder('Optional comments for approval...')
                    ->rows(3),
            ])
            ->action(function (array $data, $record) {
                $oldStatus = $record->status;

                // Step 1: First update to "Approved" status
                $record->update([
                    'status' => TaskStatusEnum::Approved->value,
                    'remarks' => $data['approval_remarks'] ?? $record->remarks,
                ]);

                // Step 2: Log the "Approved" status change
                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => TaskStatusEnum::Approved->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => Auth::user()->factory_id,
                ]);

                // Step 3: Then immediately update to "Finished" status with completed_at
                $record->update([
                    'status' => TaskStatusEnum::Finished->value,
                    'completed_at' => now(),
                ]);

                // Step 4: Log the "Finished" status change
                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => TaskStatusEnum::Approved->value,
                    'new_status' => TaskStatusEnum::Finished->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => Auth::user()->factory_id,
                ]);

                Notification::make()
                    ->title('Task Approved and Finished')
                    ->body("Task '{$record->taskTemplate->name}' has been approved and marked as finished.")
                    ->success()
                    ->send();
            })
            ->visible(function ($record) {
                // Only show if:
                // 1. Task template exists
                // 2. Task status is ApprovalPending
                // 3. Current user's email matches the approver email
                return $record->taskTemplate &&
                    $record->status === TaskStatusEnum::ApprovalPending &&
                    $record->taskTemplate->approver_email === auth()->user()->email;
            })
            ->requiresConfirmation()
            ->modalHeading('Approve Task')
            ->modalDescription(fn($record) => "Are you sure you want to approve the task '{$record->taskTemplate->name}'? This will mark it as finished.")
            ->modalSubmitActionLabel('Yes, Approve & Finish');
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->size('sm')
            ->form([
                Textarea::make('rejection_reason')
                    ->label('Rejection Reason')
                    ->placeholder('Please provide a reason for rejection...')
                    ->required()
                    ->rows(3)
                    ->helperText('This reason will be visible to the task assignee.'),
            ])
            ->action(function (array $data, $record) {
                $oldStatus = $record->status;

                $record->update([
                    'status' => TaskStatusEnum::Rejected->value,
                    'remarks' => $data['rejection_reason'],
                    'completed_at' => null, // Clear completed_at when rejected
                ]);

                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => TaskStatusEnum::Rejected->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                ]);

                Notification::make()
                    ->title('Task Rejected')
                    ->body("Task '{$record->taskTemplate->name}' has been rejected.")
                    ->warning()
                    ->send();
            })
            ->visible(function ($record) {
                // Only show if:
                // 1. Task template exists
                // 2. Task status is ApprovalPending
                // 3. Current user's email matches the approver email
                return $record->taskTemplate &&
                    $record->status === TaskStatusEnum::ApprovalPending &&
                    $record->taskTemplate->approver_email === auth()->user()->email;
            })
            ->requiresConfirmation()
            ->modalHeading('Reject Task')
            ->modalDescription(fn($record) => "Are you sure you want to reject the task '{$record->taskTemplate->name}'?")
            ->modalSubmitActionLabel('Yes, Reject');
    }

//This rejectTask is specifically for rejecting one-time tasks that are still in Pending status.

    public static function rejectTask(): Action
    {
        return Action::make('rejectTask')
            ->label('Reject Task')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->size('sm')
            ->form([
                Textarea::make('rejection_reason')
                    ->label('Rejection Reason')
                    ->placeholder('Please provide a reason for rejecting this one-time task...')
                    ->required()
                    ->rows(3)
                    ->helperText('This will permanently reject the one-time task.'),
            ])
            ->action(function (array $data, $record) {
                $oldStatus = $record->status;

                $record->update([
                    'status' => TaskStatusEnum::Rejected->value,
                    'completed_at' => null,
                ]);

                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => TaskStatusEnum::Rejected->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => Auth::user()->factory_id,
                    'remarks' =>  $data['rejection_reason'],
                ]);



                // Send email notifications
                $assignedUser = \App\Models\User::find($record->assigned_to);
                $taskCreator = \App\Models\User::find($record->taskTemplate->created_by);


                if ($taskCreator) {
                    \Illuminate\Support\Facades\Mail::to($taskCreator->email)
                        ->send(new \App\Mail\RejectOneTimeTaskNotification(
                            $record,
                            $assignedUser,
                            $taskCreator,
                            $data['rejection_reason']
                        ));
                }

                // Send to Super Admin
                $superAdmin = \App\Models\User::role('Super Admin')
                    ->where('factory_id', auth()->user()->factory_id)
                    ->first();

                if ($superAdmin && $superAdmin->id !== $taskCreator->id) {
                    \Illuminate\Support\Facades\Mail::to($superAdmin->email)
                        ->send(new \App\Mail\RejectOneTimeTaskNotification(
                            $record,
                            $assignedUser,
                            $superAdmin,
                            $data['rejection_reason']
                        ));
                }

                Notification::make()
                    ->title('One-Time Task Rejected')
                    ->body("One-time task '{$record->taskTemplate->name}' has been rejected and will not be executed.")
                    ->warning()
                    ->send();

            })
            ->visible(function ($record) {
                // Only show if:
                // 1. Task template exists
                // 2. Task template is one-time
                // 3. User has appropriate permissions
                return ($record->taskTemplate &&
                    $record->taskTemplate->is_one_time === true && $record->status === TaskStatusEnum::Pending);
            })
            ->requiresConfirmation()
            ->modalHeading('Reject One-Time Task')
            ->modalDescription(fn($record) => "Are you sure you want to reject the one-time task '{$record->taskTemplate->name}'? This action cannot be undone.")
            ->modalSubmitActionLabel('Yes, Reject Task');
    }

}
