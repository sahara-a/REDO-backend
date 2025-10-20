<?php

// database/seeders/PermissionSeeder.php
namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            ['name' => 'dashboard.view', 'module' => 'dashboard', 'section' => null, 'action' => 'view'],

            // Users
            ['name' => 'users.view', 'module' => 'users', 'section' => 'list', 'action' => 'view'],
            ['name' => 'users.create', 'module' => 'users', 'section' => 'form', 'action' => 'create'],
            ['name' => 'users.edit', 'module' => 'users', 'section' => 'details', 'action' => 'edit'],
            ['name' => 'users.delete', 'module' => 'users', 'section' => 'details', 'action' => 'delete'],

            // Roles
            ['name' => 'roles.view', 'module' => 'roles', 'section' => 'list', 'action' => 'view'],
            ['name' => 'roles.create', 'module' => 'roles', 'section' => 'form', 'action' => 'create'],
            ['name' => 'roles.edit', 'module' => 'roles', 'section' => 'details', 'action' => 'edit'],
            ['name' => 'roles.delete', 'module' => 'roles', 'section' => 'details', 'action' => 'delete'],
        ];

        foreach ($permissions as $p) {
            Permission::firstOrCreate(['name' => $p['name']], $p);
        }
    }
}
