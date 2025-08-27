<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;


class UserSeeder extends Seeder
{
    public function run(): void
    {
// Create the Super Admin role if it doesn't exist
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'factory_id' => 1]);

// Assign all permissions to Super Admin
        $superAdminRole->syncPermissions(Permission::all());

// Create the user
        /*$user = User::firstOrCreate([
            'first_name' => 'Factory',
            'last_name' => 'Admin',
            'email' => 'factory1-admin@example.com',
            'contact_number' => '9999999999',
            'password' => bcrypt('password'),
            'factory_id' => 1,
            'department_id' => null,
        ]);*/

// Assign role to user
        //$user->assignRole($superAdminRole);

        $user = User::firstorCreate([
            'first_name' => 'Factory',
            'last_name' => 'Admin',
            'email' => 'factory2-admin@example.com',
            'contact_number' => '9999999999',
            'password' => bcrypt('password'),
            'factory_id' => 2,
            'department_id' => null,

        ]);

        $user->assignRole($superAdminRole);

        $this->command->info('✅ Super Admin user and permissions created.');

    }

}
