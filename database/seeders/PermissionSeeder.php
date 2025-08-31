<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $models = ['factory', 'user', 'department', 'role', 'permission',
                     'task_frequency','task_template', 'task_template',
                    'task_occurrence',
                    'task_group', 'kpi_rating', 'designation', 'kpi',
            'tag' , 'priority'];

        $actions = ['view', 'create', 'edit', 'delete'];

        foreach ($models as $model) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$action} {$model}" , 'factory_id' => 1 ]);
            }
        }
    }
}
