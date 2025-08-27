<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Actions;

use Filament\Tables\Actions\Action;
use App\Enums\TaskStatusEnum;
use App\Models\TaskStatusLog;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use App\Mail\InfoProvidedNotification;
use Illuminate\Support\Facades\Mail;

class ProvideInfoAction
{
    public static function provide_info(): Action
    {
        return Action::make('provide_info')
            ->label('Provide Info')
            ->icon('heroicon-o-information-circle')
            ->color('primary')
            ->size('sm')
            ->form([
                Textarea::make('info_comment')
                    ->label('Information')
                    ->placeholder('Provide the requested information...')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (array $data, $record) {
                $oldStatus = $record->status;

                $record->update([
                    'status' => TaskStatusEnum::ApprovalPending->value,
                ]);

                TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => TaskStatusEnum::INFOPROVIDED->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => Auth::user()->factory_id,
                    'remarks' => $data['info_comment'],
                ]);

                // Send notification to the person who requested the info
                // This could be the approver or manager
                $notifyUserEmail = $record->taskTemplate->approver_email;
                if ($notifyUserEmail) {
                    $notifyUser = \App\Models\User::where('email', $notifyUserEmail)->first();
                    Mail::to($notifyUser)
                        ->send(new InfoProvidedNotification(
                            $record,
                            Auth::user(),
                            $notifyUser,
                            $data['info_comment'] ?? ''
                        ));
                }

                Notification::make()
                    ->title('Information Provided')
                    ->body("You have provided information for task '{$record->taskTemplate->name}'.")
                    ->success()
                    ->send();
            })
            ->visible(function ($record) {
                return $record->status === TaskStatusEnum::INFOREQUESTED
                    && $record->assigned_to === auth()->id();
            })
            ->requiresConfirmation()
            ->modalHeading('Provide Requested Information')
            ->modalDescription(fn($record) => "Submit the information requested for task '{$record->taskTemplate->name}'.")
            ->modalSubmitActionLabel('Submit Info');
    }
}
