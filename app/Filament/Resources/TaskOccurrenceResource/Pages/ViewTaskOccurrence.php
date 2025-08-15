<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Pages;

use App\Filament\Resources\TaskOccurrenceResource;
use App\Filament\Resources\TaskOccurrenceResource\Actions\ApprovalActions;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use App\Enums\TaskStatusEnum;

class ViewTaskOccurrence extends ViewRecord
{
    protected static string $resource = TaskOccurrenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Standard actions
            Actions\EditAction::make()
                ->color('primary'),

            // ✅ Approval actions in the header (top-left area)
            ApprovalActions::approve(),
            ApprovalActions::reject(),
        ];
    }

    // Optional: Add custom infolist to show task details nicely
    public function getTitle(): string
    {
        return "Task: {$this->record->taskTemplate->name}";
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // You can add widgets here if needed
        ];
    }
}
