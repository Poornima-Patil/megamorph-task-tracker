<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Pages;

use App\Filament\Resources\TaskOccurrenceResource;
use App\Enums\TaskStatusEnum;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use App\Models\TaskOccurrence;

class ListTaskOccurrences extends ListRecords
{
    protected static string $resource = TaskOccurrenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('All Tasks')
                ->badge(TaskOccurrence::count())
                ->badgeColor('primary'),
        ];

        // Get status counts
        $statusCounts = TaskOccurrence::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Define tab configurations
        $tabConfigs = [
            TaskStatusEnum::Pending->value => [
                'label' => 'Pending',
                'color' => 'gray',
            ],
            TaskStatusEnum::InProgress->value => [
                'label' => 'In Progress',
                'color' => 'info',
            ],
            TaskStatusEnum::Completed->value => [
                'label' => 'Completed',
                'color' => 'success',
            ],
            TaskStatusEnum::ApprovalPending->value => [
                'label' => 'Approval Pending',
                'color' => 'warning',
            ],
            TaskStatusEnum::Approved->value => [
                'label' => 'Approved',
                'color' => 'success',
            ],
            TaskStatusEnum::Finished->value => [
                'label' => 'Finished',
                'color' => 'success',
            ],
            TaskStatusEnum::Rejected->value => [
                'label' => 'Rejected',
                'color' => 'danger',
            ],
            TaskStatusEnum::Delayed->value => [
                'label' => 'Delayed',
                'color' => 'warning',
            ],
            TaskStatusEnum::Cancelled->value => [
                'label' => 'Cancelled',
                'color' => 'danger',
            ],
            TaskStatusEnum::OnHold->value => [
                'label' => 'On Hold',
                'color' => 'secondary',
            ],
            TaskStatusEnum::INFOREQUESTED->value => [
                'label' => 'Info Requested',
                'color' => 'warning',
            ]
        ];

        // Create tabs only for statuses that have records
        foreach ($tabConfigs as $statusValue => $config) {
            $count = $statusCounts[$statusValue] ?? 0;

            if ($count > 0) { // Only show tabs with records
                $tabs[strtolower(str_replace(' ', '_', $config['label']))] = Tab::make($config['label'])
                    ->modifyQueryUsing(fn(Builder $query) => $query->where('status', $statusValue))
                    ->badge($count)
                    ->badgeColor($config['color']);
            }
        }

        return $tabs;
    }
}
