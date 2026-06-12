<?php

namespace Tests\Feature;

use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\Clients\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ActionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $user;
    }

    public function test_viewer_sees_no_create_or_edit_actions(): void
    {
        $this->actingAsRole('viewer');
        $client = Client::factory()->create();

        Livewire::test(ListClients::class)
            ->assertActionHidden('create')
            ->assertTableActionHidden('edit', $client);

        Livewire::test(ListOrders::class)
            ->assertActionHidden('create');
    }

    public function test_manager_can_create_and_edit_but_not_delete_clients(): void
    {
        $this->actingAsRole('manager');
        $client = Client::factory()->create();

        // Create action available to a manager.
        Livewire::test(ListClients::class)
            ->assertActionVisible('create')
            ->assertTableActionVisible('edit', $client);

        // Edit allowed, delete hidden (no delete_client permission).
        $component = Livewire::test(EditClient::class, ['record' => $client->getRouteKey()])
            ->assertActionHidden('delete')
            ->assertActionHidden('forceDelete');
        $this->fillFormData($component, ['name' => 'Renamed By Manager']);
        $component->call('save')->assertHasNoFormErrors();

        $this->assertSame('renamed-by-manager-'.$client->id, $client->fresh()->slug);
    }

    public function test_admin_sees_delete_actions(): void
    {
        $this->actingAsRole('admin');
        $client = Client::factory()->create();

        Livewire::test(ListClients::class)
            ->assertActionVisible('create')
            ->assertTableActionVisible('edit', $client);

        Livewire::test(EditClient::class, ['record' => $client->getRouteKey()])
            ->assertActionVisible('delete');
    }

    public function test_orders_relation_manager_lists_a_clients_orders(): void
    {
        $this->actingAsRole('admin');
        $client = Client::factory()->create();
        $orders = Order::factory(2)->for($client)->create();
        Order::factory()->create(); // another client's order — must not appear

        Livewire::test(OrdersRelationManager::class, [
            'ownerRecord' => $client,
            'pageClass' => EditClient::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords($orders);
    }

    public function test_orders_tab_is_hidden_without_order_permission(): void
    {
        // A role that manages clients but has no order permissions at all.
        Role::findOrCreate('client-only', 'web')->syncPermissions([
            'view_any_client', 'view_client', 'update_client',
        ]);

        $user = $this->actingAsRole('client-only');
        $client = Client::factory()->create();

        // They can open the client edit page...
        $this->get(route('filament.admin.resources.clients.edit', $client))->assertOk();

        // ...but the orders relation manager tab is gated off.
        $this->assertFalse(
            OrdersRelationManager::canViewForRecord($client, EditClient::class)
        );
        $this->assertTrue($user->can('update', $client));
    }
}
