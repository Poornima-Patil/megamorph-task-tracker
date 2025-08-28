<?php

namespace App\Filament\Resources\TaskTemplateResource\Pages;

use App\Filament\Resources\TaskTemplateResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTaskTemplate extends EditRecord
{
    protected static string $resource = TaskTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (!array_key_exists('is_renewal', $data)) {
            $data['is_renewal'] = false;
        }


        if (
            $data['is_renewal'] &&
            !empty($data['expiry_date']) &&
            !empty($data['renewal_days_lead'])
        ) {
            $data['start_date'] = now();
            $data['repeat_date'] = \Carbon\Carbon::parse($data['expiry_date'])
                ->subDays($data['renewal_days_lead'])
                ->toDateString();
        }
        return $data;
    }




}
