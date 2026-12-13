<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $editorRole = Role::firstOrCreate(['name' => 'editor']);
        $userRole = Role::firstOrCreate(['name' => 'user']);


        \App\Models\User::firstOrCreate(['email' => 'testnihir@gmail.com'], [
        'name' => 'Test Admin',
        'password' => bcrypt('password'),
        ])->assignRole($adminRole);

        \App\Models\User::firstOrCreate(['email' => 'testeditor@gmail.com'], [
        'name' => 'Test Editor',
        'password' => bcrypt('password'),
        ])->assignRole($editorRole);

        \App\Models\User::firstOrCreate(['email' => 'testuser@gmail.com'], [
        'name' => 'Test User',
        'password' => bcrypt('password'),
        ])->assignRole($userRole);

        $adminPermissions = Permission::all(); // Assuming admins have all permissions

        $editorPermissions = Permission::whereIn('name', [
        'product-access',
        'product-create',
        'product-edit',
        'product-delete',
        // Add more permissions specific to Editors here
        ])->get();

        // Plain users get no catalogue/admin permissions by default.
        $userPermissions = collect();

        $adminRole->syncPermissions($adminPermissions);

        // Assign permissions to the Editor role
        $editorRole->syncPermissions($editorPermissions);

        // Assign permissions to the Member role
        $userRole->syncPermissions($userPermissions);
    }
}
