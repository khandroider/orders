<?php

namespace Tests\Feature;

use App\Enums\ClientRole;
use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ClientResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_list_page_renders_with_clients(): void
    {
        $clients = Client::factory(3)->create();

        Livewire::test(ListClients::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords($clients);
    }

    public function test_creating_a_client_creates_account_and_generates_slug(): void
    {
        $component = Livewire::test(CreateClient::class);
        $this->fillFormData($component, [
            'name' => 'Иван Петров',
            'email' => 'ivan@example.com',
            'phone' => '+7 999 123-45-67',
            'role' => ClientRole::Vip->value,
            'password' => 'secret123',
        ]);
        $component->call('create')->assertHasNoFormErrors();

        $client = Client::firstWhere('email', 'ivan@example.com');

        // Profile + auto-generated slug (full name + id).
        $this->assertNotNull($client);
        $this->assertSame('ivan-petrov-'.$client->id, $client->slug);

        // A backing login account was created with the chosen password.
        $this->assertNotNull($client->user);
        $this->assertSame('ivan@example.com', $client->user->email);
        $this->assertTrue(Hash::check('secret123', $client->user->password));

        // The segment role is stored as a spatie role on that user.
        $this->assertTrue($client->user->hasRole('vip'));
        $this->assertSame(ClientRole::Vip, $client->fresh()->role);
    }

    public function test_creating_a_client_requires_a_password(): void
    {
        $component = Livewire::test(CreateClient::class);
        $this->fillFormData($component, [
            'name' => 'No Password',
            'email' => 'nopass@example.com',
            'role' => ClientRole::Regular->value,
        ]);
        $component->call('create')
            ->assertHasFormErrors(['password' => 'required']);

        $this->assertDatabaseMissing('clients', ['email' => 'nopass@example.com']);
    }

    public function test_editing_regenerates_slug_changes_role_and_password(): void
    {
        $client = Client::factory()->role(ClientRole::Regular)->create(['name' => 'Old Name']);

        $component = Livewire::test(EditClient::class, ['record' => $client->getRouteKey()]);
        $this->fillFormData($component, [
            'name' => 'New Name',
            'role' => ClientRole::Partner->value,
            'password' => 'changed456',
        ]);
        $component->call('save')->assertHasNoFormErrors();

        $client->refresh();

        $this->assertSame('new-name-'.$client->id, $client->slug);
        $this->assertSame(ClientRole::Partner, $client->role);
        $this->assertTrue($client->user->hasRole('partner'));
        $this->assertFalse($client->user->hasRole('regular'));
        $this->assertTrue(Hash::check('changed456', $client->user->fresh()->password));
    }

    public function test_client_can_be_soft_deleted(): void
    {
        $client = Client::factory()->create();

        Livewire::test(EditClient::class, ['record' => $client->getRouteKey()])
            ->callAction('delete');

        $this->assertSoftDeleted($client);
    }
}
