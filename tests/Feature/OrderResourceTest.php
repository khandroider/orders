<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderResourceTest extends TestCase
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

    public function test_creating_an_order_through_the_panel(): void
    {
        $client = Client::factory()->create();

        $component = Livewire::test(CreateOrder::class);
        $this->fillFormData($component, [
            'client_id' => $client->id,
            'title' => 'Поставка оборудования',
            'type' => OrderType::Express->value,
            'amount' => 12500.50,
            'status' => OrderStatus::InProgress->value,
            'ordered_at' => '2026-06-01',
        ]);
        $component->call('create')->assertHasNoFormErrors();

        $this->assertDatabaseHas('orders', [
            'client_id' => $client->id,
            'title' => 'Поставка оборудования',
            'type' => OrderType::Express->value,
            'status' => OrderStatus::InProgress->value,
        ]);
    }

    public function test_orders_can_be_filtered_by_status(): void
    {
        $client = Client::factory()->create();
        $newOrder = Order::factory()->for($client)->create(['status' => OrderStatus::New]);
        $doneOrder = Order::factory()->for($client)->create(['status' => OrderStatus::Completed]);

        Livewire::test(ListOrders::class)
            ->filterTable('status', OrderStatus::New->value)
            ->assertCanSeeTableRecords([$newOrder])
            ->assertCanNotSeeTableRecords([$doneOrder]);
    }

    public function test_orders_can_be_filtered_by_client(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $orderA = Order::factory()->for($clientA)->create();
        $orderB = Order::factory()->for($clientB)->create();

        Livewire::test(ListOrders::class)
            ->filterTable('client_id', $clientA->id)
            ->assertCanSeeTableRecords([$orderA])
            ->assertCanNotSeeTableRecords([$orderB]);
    }
}
