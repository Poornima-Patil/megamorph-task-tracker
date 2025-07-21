<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Pages;

use App\Filament\Resources\TaskOccurrenceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTaskOccurrences extends ListRecords
{
    protected static string $resource = TaskOccurrenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
