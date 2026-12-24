<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Create the default roles. This is safe to run on every deployment.
     */
    public function run(): void
    {
        Role::updateOrCreate(['name' => 'admin'], [
            'permissions' => array_column(Permission::cases(), 'value'),
        ]);

        Role::firstOrCreate(['name' => 'support'], [
            'permissions' => [Permission::ViewUsers->value, Permission::ViewLoginAttempts->value],
        ]);
    }
}
