<?php

namespace App\Filament\Resources\KPIRatingResource\Pages;

use App\Filament\Resources\KPIRatingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditKPIRating extends EditRecord
{
    protected static string $resource = KPIRatingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
