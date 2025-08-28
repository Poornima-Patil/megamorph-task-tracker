<?php

namespace App\Filament\Resources\TaskTemplateResource\Pages;

use App\Filament\Resources\TaskTemplateResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Enums\TaskTemplateStatusEnum;
use Illuminate\Support\Facades\Log as FacadesLog;
use Illumintate\Support\Facades\Log;

class CreateTaskTemplate extends CreateRecord
{
    protected static string $resource = TaskTemplateResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {

        if (!array_key_exists('is_renewal', $data)) {
            $data['is_renewal'] = false;
        }

        if (
            $data['is_renewal'] &&
            !empty($data['expiry_date']) &&
            !empty($data['renewal_lead_days'])
        ) {
            $model = new \App\Models\TaskTemplate($data);
            $model->setRenewalDates();
            $data['start_date'] = $model->start_date;
            $data['repeat_date'] = $model->repeat_date;
            \Log::info('Renewal dates set for task template', [
                'start_date' => $data['start_date'],
                'repeat_date' => $data['repeat_date'],
            ]);
        }


        return $data;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();


        $creator = \App\Models\User::find($data['created_by']);
        \Log::info('Task Template created by', [
            'user_id' => $creator->id ?? null,
            'user_name' => $creator->first_name ?? 'Unknown',
            'email' => $creator->email ?? 'No email',
        ]);

        if ($creator && $creator->hasRole('Super Admin') || $data['is_one_time'] === true) {
            $data['status'] = TaskTemplateStatusEnum::Approved;
        } else {
            $data['status'] = TaskTemplateStatusEnum::Pending_Approval;
        }

        if (!array_key_exists('is_renewal', $data)) {
            $data['is_renewal'] = false;
        }


        if (
            $data['is_renewal'] &&
            !empty($data['expiry_date']) &&
            !empty($data['renewal_lead_days'])
        ) {
            $model = new \App\Models\TaskTemplate($data);
            $model->setRenewalDates();
            $data['start_date'] = $model->start_date;
            $data['repeat_date'] = $model->repeat_date;
            \Log::info('Renewal dates set for task template', [
                'start_date' => $data['start_date'],
                'repeat_date' => $data['repeat_date'],
            ]);
        }

        return $data;
    }

}
