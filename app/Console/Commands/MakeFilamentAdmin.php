<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class MakeFilamentAdmin extends Command
{
    protected $signature = 'make:filament-admin
        {--name= : The user\'s name}
        {--email= : The user\'s email (login)}
        {--password= : The user\'s password}';

    protected $description = 'Create a Filament user and grant the admin role';

    public function handle(): int
    {
        $name = $this->option('name') ?? text('Name', required: true);
        $email = $this->option('email') ?? text('Email', required: true);
        $password = $this->option('password') ?? password('Password', required: true);

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // The admin role (with its permissions) must exist before we assign it.
        if (! Role::where('name', 'admin')->where('guard_name', 'web')->exists()) {
            $this->warn('Admin role not found — seeding roles and permissions...');
            $this->call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $user->assignRole('admin');

        $this->info("Admin user [{$email}] created and granted the admin role.");

        return self::SUCCESS;
    }
}
