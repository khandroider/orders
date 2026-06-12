<?php

namespace Tests\Feature;

use App\Enums\ClientRole;
use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('filament.admin.resources.clients.index'))
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    /**
     * @return list<array{string}>
     */
    public static function staffRoles(): array
    {
        return [['admin'], ['manager'], ['viewer']];
    }

    #[DataProvider('staffRoles')]
    public function test_staff_can_open_clients_and_orders(string $role): void
    {
        $this->actingAs($this->userWithRole($role));

        $this->get(route('filament.admin.resources.clients.index'))->assertOk();
        $this->get(route('filament.admin.resources.orders.index'))->assertOk();
    }

    public function test_client_account_cannot_access_the_panel(): void
    {
        $clientUser = $this->userWithRole(ClientRole::Vip->value);

        $this->actingAs($clientUser);

        $this->get(route('filament.admin.resources.clients.index'))->assertForbidden();
        $this->get(route('filament.admin.pages.dashboard'))->assertForbidden();
    }

    public function test_user_without_role_cannot_access_the_panel(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('filament.admin.resources.clients.index'))->assertForbidden();
    }

    public function test_viewer_cannot_open_create_pages(): void
    {
        $this->actingAs($this->userWithRole('viewer'));

        // Reading is allowed...
        $this->get(route('filament.admin.resources.clients.index'))->assertOk();
        // ...but creating is not.
        $this->get(route('filament.admin.resources.clients.create'))->assertForbidden();
        $this->get(route('filament.admin.resources.orders.create'))->assertForbidden();
    }

    public function test_viewer_cannot_open_edit_pages(): void
    {
        $this->actingAs($this->userWithRole('viewer'));

        $client = Client::factory()->create();
        $order = Order::factory()->for($client)->create();

        $this->get(route('filament.admin.resources.clients.edit', $client))->assertForbidden();
        $this->get(route('filament.admin.resources.orders.edit', $order))->assertForbidden();
    }

    public function test_only_admin_can_manage_roles(): void
    {
        $this->actingAs($this->userWithRole('admin'));
        $this->get(route('filament.admin.resources.roles.index'))->assertOk();

        $this->actingAs($this->userWithRole('manager'));
        $this->get(route('filament.admin.resources.roles.index'))->assertForbidden();
    }
}
