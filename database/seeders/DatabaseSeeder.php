<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Panel users, one per role.
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret'),
        ])->assignRole('admin');

        User::factory()->create([
            'name' => 'Manager',
            'email' => 'manager@example.com',
        ])->assignRole('manager');

        User::factory()->create([
            'name' => 'Viewer',
            'email' => 'viewer@example.com',
        ])->assignRole('viewer');

        // 10 clients, each with 1-5 orders (>= 30 orders total).
        Client::factory(10)
            ->create()
            ->each(fn (Client $client) => Order::factory(fake()->numberBetween(3, 5))
                ->for($client)
                ->create());
    }
}
