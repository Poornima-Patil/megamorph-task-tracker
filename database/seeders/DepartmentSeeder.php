<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'HR'
        ];

        foreach ($departments as $name) {
            Department::create([
                'name' => $name,
                'hod_user_id' => null,
            ]);
        }
    }
}
