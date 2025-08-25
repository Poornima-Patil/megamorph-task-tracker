<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Pages;

use App\Enums\TaskStatusEnum;
use App\Filament\Resources\TaskOccurrenceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditTaskOccurrence extends EditRecord
{
    protected static string $resource = TaskOccurrenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    public function mutateFormDataBeforeSave(array $data): array
    {
        $originalStatus = $this->record->status ?? null;
        $newStatus = isset($data['status']) ? TaskStatusEnum::from($data['status']) : null;

        // Log status change if status changed
        if ($originalStatus && $newStatus && $originalStatus !== $newStatus) {
            \App\Models\TaskStatusLog::create([
                'task_occurrence_id' => $this->record->id,
                'changed_by' => auth()->id(),
                'old_status' => $originalStatus->value,
                'new_status' => $newStatus->value,
                'changed_at' => now(),
                'assigned_to' => $data['assigned_to'] ?? null,
                'factory_id' => Auth::user()->factory_id,
            ]);
        }

        // Set completed_at ONLY when status changes to Finished
        if ($newStatus === TaskStatusEnum::Finished) {
            // Only set completed_at if it's not already set or if status is changing to Finished
            if (!$this->record->completed_at || $originalStatus !== TaskStatusEnum::Finished) {
                $data['completed_at'] = now();
            }
        }

        // Clear completed_at if status is changed away from Finished
        if ($newStatus && $newStatus !== TaskStatusEnum::Finished) {
            $data['completed_at'] = null;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->record;
        $template = $record->taskTemplate;
        // Only act if status was set to completed
        if ($record->status === TaskStatusEnum::Completed) {
                     $newStatus = null;
            if ($template->is_renewal) {
                // Only mark as Finished if NOT a renewal task
                $newStatus = TaskStatusEnum::UPDATE_RENEWAL;
                \Log::debug('[afterSave] Setting status to UPDATE_RENEWAL for renewal task');
                $record->completed_at = now();
            } elseif ($template->approval_required) {
                $newStatus = TaskStatusEnum::ApprovalPending;
            } else {
                $newStatus = TaskStatusEnum::Finished;
                $record->completed_at = now();
            }
            // If no approval required, the system command will mark it as Finished later

            // Only update if we need to change the status
            if ($newStatus && $record->status !== $newStatus) {
                $oldStatus = $record->status;
                $record->status = $newStatus;
                // Set completed_at to now
                $record->save();

                \Log::debug('[afterSave] Status changed', [
                    'old_status' => $oldStatus?->value,
                    'new_status' => $newStatus->value,
                ]);

                // Log this automatic status change
                \App\Models\TaskStatusLog::create([
                    'task_occurrence_id' => $record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $oldStatus->value,
                    'new_status' => $newStatus->value,
                    'changed_at' => now(),
                    'assigned_to' => $record->assigned_to,
                    'factory_id' => $record->factory_id,
                ]);
            }
        }
    }
}
