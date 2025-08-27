<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Actions;

use Filament\Tables\Actions\Action;
use App\Enums\TaskStatusEnum;
use App\Models\TaskStatusLog;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use App\Mail\InfoRequestedNotification;
use Illuminate\Support\Facades\Mail;



class RequestInfoAction
{
    public static function request_info(): Action
    {
        return Action::make('request_info')
            ->label('Request Info')
            ->icon('heroicon-o-question-mark-circle')
            ->color('warning')
            ->size('sm')
            ->form([
                Textarea::make('request_info_comment')
                    ->label('Request Info Comment')
                    ->placeholder('Provide Info Rquest Comments here')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (array $data, $record) {
                $oldStatus = $record->status;

                $record->update([
                    'status' => TaskStatusEnum::INFOREQUESTED->value,
                ]);

                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => TaskStatusEnum::INFOREQUESTED->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => Auth::user()->factory_id,
                    'remarks' => $data['request_info_comment'],
                ]);

                if ($record->assignee) {
                    Mail::to($record->assignee->email)
                        ->send(new InfoRequestedNotification(
                            $record,
                            $record->assignee,
                            Auth::user(),
                            $data['request_info_comment'] ?? ''
                        ));
                }

                Notification::make()
                    ->title('Request for More Information')
                    ->body("Task '{$record->taskTemplate->name}' has been marked as 'Request Info'.")
                    ->warning()
                    ->send();
            })
            ->visible(function ($record) {
                return $record->taskTemplate &&
                    $record->status === TaskStatusEnum::ApprovalPending &&
                    $record->taskTemplate->approver_email === auth()->user()->email;
            })
            ->requiresConfirmation()
            ->modalHeading('Request More Information')
            ->modalDescription(fn($record) => "Are you sure you want to request more information for the task '{$record->taskTemplate->name}'?")
            ->modalSubmitActionLabel('Yes, Request Info');
    }
}
