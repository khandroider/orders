<?php

namespace Database\Factories;

use App\Enums\ClientRole;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        $name = fake()->unique()->name();

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+7'.fake()->numerify('##########'),
            // slug is generated automatically from the name by the model
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Client $client): void {
            // Give every client a random segment role unless one is already set.
            if ($client->role === null) {
                $this->assignRole($client, fake()->randomElement(ClientRole::cases()));
            }
        });
    }

    /**
     * Force a specific segment role for the client.
     */
    public function role(ClientRole $role): static
    {
        return $this->afterCreating(fn (Client $client) => $this->assignRole($client, $role));
    }

    private function assignRole(Client $client, ClientRole $role): void
    {
        Role::findOrCreate($role->value, 'web');
        $client->user->syncRoles([$role->value]);
    }
}
