<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Pages;

use App\Filament\Resources\TaskOccurrenceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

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


            if($originalStatus != $data['status']) {
                \App\Models\TaskStatusLog::create([
                    'task_occurrence_id' => $this->record->id,
                    'changed_by' => auth()->id(),
                    'old_status' => $originalStatus,
                    'new_status' => $data['status'],
                    'changed_at' => now(),
                    'assigned_to' => $data['assigned_to'] ?? null,
                ]);
            }
            


        return $data;
    }

}
