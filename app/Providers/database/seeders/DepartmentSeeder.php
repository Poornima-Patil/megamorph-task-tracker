<?php

namespace App\Providers\database\seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'HR',
            'Security',
            'Quality',
        ];

        foreach ($departments as $name) {
            Department::create([
                'name' => $name,
                'hod_user_id' => null,
            ]);
        }
    }
}
