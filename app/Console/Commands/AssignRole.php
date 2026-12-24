<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('user:assign-role {email} {role}')]
#[Description('Give a role to a user, for example to create the first admin')]
class AssignRole extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::firstWhere('email', Str::lower($this->argument('email')));
        $role = Role::firstWhere('name', $this->argument('role'));

        if ($user === null || $role === null) {
            $this->error($user === null ? 'No user has this email.' : 'This role does not exist. Run "php artisan db:seed --class=RoleSeeder" first.');

            return self::FAILURE;
        }

        $user->roles()->syncWithoutDetaching($role);

        $this->info("{$user->email} now has the {$role->name} role.");

        return self::SUCCESS;
    }
}
