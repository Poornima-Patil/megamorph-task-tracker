<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Pages;

use App\Filament\Resources\TaskOccurrenceResource;
use App\Enums\TaskStatusEnum;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;
use App\Models\TaskOccurrence;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class ListTaskOccurrences extends ListRecords
{
    protected static string $resource = TaskOccurrenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }

    protected static function applyRoleBasedFiltering(Builder $query): Builder
    {
        $user = Auth::user();

        // Super Admin sees all tasks in their factory (if they have a factory_id)
        if ($user->hasRole('Super Admin')) {
            if ($user->factory_id) {
                return $query->where('factory_id', $user->factory_id);
            }
            return $query; // No factory restriction if no factory_id
        }

        // Apply factory filtering for non-Super Admin users
        $query->where('factory_id', $user->factory_id);

        // Manager sees all task occurrences in their department within their factory
        if ($user->hasRole('Manager')) {
            $userDepartmentIds = $user->departments->pluck('id');

            return $query->whereHas('taskTemplate', function ($q) use ($userDepartmentIds, $user) {
                $q->where(function ($subQuery) use ($userDepartmentIds, $user) {
                    $subQuery->whereIn('department_id', $userDepartmentIds)
                        ->orWhere('created_by', $user->id);
                });
            });
        }

        // Employee sees only tasks assigned to them within their factory
        if ($user->hasRole('Employee')) {
            return $query->where('assigned_to', $user->id);
        }

        // Default: restrict everything
        return $query->whereNull('id');
    }

    public function getTableQuery(): Builder
    {
        $query = parent::getTableQuery()->with('taskTemplate')
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);

        return static::applyRoleBasedFiltering($query);
    }

    public function getTabs(): array
    {
        // Use the same base query as getTableQuery to ensure consistency
        $baseQuery = $this->getTableQuery();

        $tabs = [
            'all' => Tab::make('All Tasks')
                ->badge($baseQuery->count())
                ->badgeColor('primary'),
        ];

        // Get status counts with the same filtering
        $statusCounts = (clone $baseQuery)->selectRaw('status, COUNT(*) as count')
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
            TaskStatusEnum::Pause->value => [
                'label' => 'Pause',
                'color' => 'secondary',
            ],
            TaskStatusEnum::INFOREQUESTED->value => [
                'label' => 'Info Requested',
                'color' => 'warning',
            ],
            TaskStatusEnum::Reassigned->value => [
                'label' => 'Reassigned',
                'color' => 'info'
            ],
            TaskStatusEnum::CompletedOntime->value => [
                'label' => 'Completed On Time',
                'color' => 'success'
            ],
            TaskStatusEnum::Missed->value => [
                'label' => 'Missed',
                'color' => 'danger'
            ],
            TaskStatusEnum::Overdue->value => [
                'label' => 'Overdue',
                'color' => 'danger'
            ],
            TaskStatusEnum::NotStarted->value => [
                'label' => 'Not Started',
                'color' => 'gray'
            ],
            TaskStatusEnum::INFOPROVIDED->value => [
                'label' => 'Info Provided',
                'color' => 'info'
            ],
            TaskStatusEnum::UPDATE_RENEWAL->value => [
                'label' => 'Update Renewal',
                'color' => 'warning'
            ],
        ];

        // Create tabs only for statuses that have records
        foreach ($tabConfigs as $statusValue => $config) {
            $count = $statusCounts[$statusValue] ?? 0;

            if ($count > 0) { // Only show tabs with records
                $tabs[strtolower(str_replace(' ', '_', $config['label']))] = Tab::make($config['label'])
                    ->modifyQueryUsing(function (Builder $query) use ($statusValue) {
                        return $query->where('status', $statusValue);
                    })
                    ->badge($count)
                    ->badgeColor($config['color']);
            }
        }

        return $tabs;
    }
}
