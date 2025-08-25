<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Super Admin',
            'Manager',
            'Employee',
            'Auditor'
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role , 'factory_id' => 1]);
        }
    }
}
