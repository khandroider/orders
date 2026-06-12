<?php

namespace Database\Seeders;

use App\Enums\ClientRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * All CRUD permissions for clients and orders.
     *
     * @var array<string, list<string>>
     */
    public const PERMISSIONS = [
        'client' => [
            'view_any_client',
            'view_client',
            'create_client',
            'update_client',
            'delete_client',
            'restore_client',
            'force_delete_client',
        ],
        'order' => [
            'view_any_order',
            'view_order',
            'create_order',
            'update_order',
            'delete_order',
        ],
        'role' => [
            'view_any_role',
            'view_role',
            'create_role',
            'update_role',
            'delete_role',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = array_merge(...array_values(self::PERMISSIONS));

        foreach ($all as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Admin — full access to everything.
        Role::findOrCreate('admin', 'web')->syncPermissions($all);

        // Manager — can view, create and update, plus delete orders. No client deletion.
        Role::findOrCreate('manager', 'web')->syncPermissions([
            'view_any_client', 'view_client', 'create_client', 'update_client',
            'view_any_order', 'view_order', 'create_order', 'update_order', 'delete_order',
        ]);

        // Viewer — read-only.
        Role::findOrCreate('viewer', 'web')->syncPermissions([
            'view_any_client', 'view_client',
            'view_any_order', 'view_order',
        ]);

        // Client segment roles — no panel permissions, used only to label clients.
        foreach (ClientRole::values() as $segment) {
            Role::findOrCreate($segment, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
