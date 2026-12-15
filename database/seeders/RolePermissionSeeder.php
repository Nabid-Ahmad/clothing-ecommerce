<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const GUARD = 'admin';

    /**
     * @return array<string, list<string>>
     */
    public static function groupedPermissions(): array
    {
        return [
            'dashboard' => ['dashboard.view'],
            'categories' => [
                'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
            ],
            'brands' => [
                'brands.view', 'brands.create', 'brands.edit', 'brands.delete',
            ],
            'attributes' => [
                'attributes.view', 'attributes.manage',
            ],
            'products' => [
                'products.view', 'products.create', 'products.edit', 'products.delete', 'products.publish',
            ],
            'inventory' => [
                'inventory.view', 'inventory.adjust', 'inventory.manage',
            ],
            'sales' => [
                'orders.view', 'orders.manage', 'orders.cancel',
                'payments.view', 'payments.manage',
                'couriers.view', 'couriers.manage',
                'coupons.manage',
            ],
            'customers' => ['customers.view', 'customers.manage', 'reviews.moderate'],
            'content' => ['blogs.manage', 'pages.manage', 'banners.manage', 'seo.manage'],
            'insights' => ['analytics.view', 'reports.view', 'reports.export'],
            'system' => [
                'settings.view', 'settings.edit',
                'roles.view', 'roles.manage',
                'activity_logs.view', 'notifications.view',
            ],
        ];
    }

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::groupedPermissions() as $group => $permissions) {
            foreach ($permissions as $permissionName) {
                Permission::query()->updateOrCreate(
                    ['name' => $permissionName, 'guard_name' => self::GUARD],
                    ['group_name' => $group],
                );
            }
        }

        $allPermissions = Permission::query()
            ->where('guard_name', self::GUARD)
            ->pluck('name')
            ->all();

        $superAdmin = Role::query()->firstOrCreate([
            'name' => 'Super Admin',
            'guard_name' => self::GUARD,
        ]);
        $superAdmin->syncPermissions($allPermissions);

        $storeManager = Role::query()->firstOrCreate([
            'name' => 'Store Manager',
            'guard_name' => self::GUARD,
        ]);
        $storeManager->syncPermissions([
            'dashboard.view',
            'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
            'brands.view', 'brands.create', 'brands.edit', 'brands.delete',
            'attributes.view', 'attributes.manage',
            'products.view', 'products.create', 'products.edit', 'products.delete', 'products.publish',
            'inventory.view', 'inventory.adjust', 'inventory.manage',
            'orders.view', 'orders.manage', 'orders.cancel',
            'couriers.view', 'couriers.manage', 'coupons.manage',
            'customers.view', 'customers.manage', 'reviews.moderate',
            'analytics.view', 'reports.view', 'notifications.view',
        ]);

        $orderExecutive = Role::query()->firstOrCreate([
            'name' => 'Order & Fulfillment Executive',
            'guard_name' => self::GUARD,
        ]);
        $orderExecutive->syncPermissions([
            'dashboard.view',
            'orders.view', 'orders.manage',
            'couriers.view', 'couriers.manage',
            'inventory.view', 'customers.view', 'notifications.view',
        ]);

        $contentEditor = Role::query()->firstOrCreate([
            'name' => 'Content & SEO Editor',
            'guard_name' => self::GUARD,
        ]);
        $contentEditor->syncPermissions([
            'dashboard.view',
            'categories.view', 'brands.view', 'attributes.view',
            'products.view', 'products.edit',
            'blogs.manage', 'pages.manage', 'banners.manage', 'seo.manage',
            'reviews.moderate', 'notifications.view',
        ]);

        $financeViewer = Role::query()->firstOrCreate([
            'name' => 'Finance & Reports Viewer',
            'guard_name' => self::GUARD,
        ]);
        $financeViewer->syncPermissions([
            'dashboard.view',
            'orders.view', 'payments.view', 'inventory.view',
            'analytics.view', 'reports.view', 'reports.export',
        ]);
    }
}
