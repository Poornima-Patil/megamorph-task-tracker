<?php

namespace App\Providers\database\seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;


class UserSeeder extends Seeder
{
public function run(): void
{
// Create the Super Admin role if it doesn't exist
$superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);

// Assign all permissions to Super Admin
$superAdminRole->syncPermissions(Permission::all());

// Create the user
$user = User::create([
'first_name'     => 'Super',
'last_name'      => 'Admin',
'email'          => 'admin@example.com',
'contact_number' => '9999999999',
'password'       => bcrypt('password'),
'department_id'  => null,
]);

// Assign role to user
$user->assignRole($superAdminRole);

$this->command->info('✅ Super Admin user and permissions created.');
}
}
