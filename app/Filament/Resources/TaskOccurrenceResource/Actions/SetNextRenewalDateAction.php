<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Actions;

use Filament\Tables\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use App\Enums\TaskStatusEnum;

class SetNextRenewalDateAction
{
    public static function make(): Action
    {
        return Action::make('setNextRenewalDate')
            ->label('Set Next Renewal Date')
            ->icon('heroicon-o-calendar')
            ->color('primary')
            ->form([
                DatePicker::make('next_renewal_date')
                    ->label('Next Renewal Date')
                    ->required(),
            ])
            ->action(function ($record, $data) {
                $template = $record->taskTemplate;
                $oldStatus = $record->status->value;

                if ($template && $template->renewal_lead_days) {
                    $repeatDate = \Carbon\Carbon::parse($data['next_renewal_date'])
                        ->subDays($template->renewal_lead_days)
                        ->toDateString();

                    // Update template repeat_date and occurrence due_date
                    $template->update(['repeat_date' => $repeatDate]);
                    $template->update([
                        'expiry_date' => $data['next_renewal_date'],
                        'due_date' => $repeatDate,
                        'status' => \App\Enums\TaskStatusEnum::Completed->value,
                        'completed_at' => now(),
                    ]);

                    \App\Models\TaskStatusLog::create([
                        'task_occurrence_id' => $record->id,
                        'changed_by' => auth()->id(),
                        'old_status' => $oldStatus,
                        'new_status' => \App\Enums\TaskStatusEnum::Completed->value,
                        'changed_at' => now(),
                        'assigned_to' => $record->assigned_to,
                        'factory_id' => $record->factory_id,
                    ]);

                    // Approval logic (if needed)
                    if ($template->approval_required) {
                        $record->update([
                            'status' => \App\Enums\TaskStatusEnum::ApprovalPending->value,
                        ]);
                        \App\Models\TaskStatusLog::create([
                            'task_occurrence_id' => $record->id,
                            'changed_by' => auth()->id(),
                            'old_status' => \App\Enums\TaskStatusEnum::Completed->value,
                            'new_status' => \App\Enums\TaskStatusEnum::ApprovalPending->value,
                            'changed_at' => now(),
                            'assigned_to' => $record->assigned_to,
                            'factory_id' => $record->factory_id,
                        ]);
                    } else {
                        $record->update([
                            'status' => \App\Enums\TaskStatusEnum::Finished->value,
                        ]);
                        \App\Models\TaskStatusLog::create([
                            'task_occurrence_id' => $record->id,
                            'changed_by' => auth()->id(),
                            'old_status' => \App\Enums\TaskStatusEnum::Completed->value,
                            'new_status' => \App\Enums\TaskStatusEnum::Finished->value,
                            'changed_at' => now(),
                            'assigned_to' => $record->assigned_to,
                            'factory_id' => $record->factory_id,
                        ]);
                    }
                }

                Notification::make()
                    ->title('Next Renewal Date Set')
                    ->body('The next renewal date and repeat date have been updated.')
                    ->success()
                    ->send();
            })
            ->visible(function ($record) {
                return $record->status->value === TaskStatusEnum::UPDATE_RENEWAL->value
                    && $record->taskTemplate?->is_renewal === true;
            });
    }
}
