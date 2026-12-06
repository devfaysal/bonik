<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControl
{
    public const GUARD = 'web';

    /** @var array<string, string> */
    public const PERMISSIONS = [
        'invoices.view' => 'View sales invoices',
        'invoices.create' => 'Create sales invoices',
        'profit.view' => 'View profit reports',
        'payments.view' => 'View payments',
        'payments.create' => 'Record customer payments',
        'customers.view' => 'View customers',
        'customers.manage' => 'Create and edit customers',
        'inventory.view' => 'View inventory and price tags',
        'inventory.manage' => 'Manage products and stock',
        'quotes.view' => 'View quotations',
        'quotes.manage' => 'Create, accept, and convert quotations',
        'purchases.manage' => 'Manage purchases and supplier payments',
        'service.view' => 'View after-sales claims and returns',
        'warranty.create' => 'Open warranty claims',
        'warranty.manage' => 'Update warranty claims',
        'returns.manage' => 'Post returns and refunds',
        'staff.manage' => 'Manage staff accounts',
        'roles.manage' => 'Manage roles and permissions',
        'settings.manage' => 'Manage business settings',
        'audit.view' => 'View audit log',
    ];

    /** @var array<string, list<string>> */
    public const ROLE_PERMISSIONS = [
        'administrator' => [
            'invoices.view',
            'invoices.create',
            'profit.view',
            'payments.view',
            'payments.create',
            'customers.view',
            'customers.manage',
            'inventory.view',
            'inventory.manage',
            'quotes.view',
            'quotes.manage',
            'purchases.manage',
            'service.view',
            'warranty.create',
            'warranty.manage',
            'returns.manage',
            'staff.manage',
            'roles.manage',
            'settings.manage',
            'audit.view',
        ],
        'manager' => [
            'invoices.view',
            'invoices.create',
            'profit.view',
            'payments.view',
            'payments.create',
            'customers.view',
            'customers.manage',
            'inventory.view',
            'inventory.manage',
            'quotes.view',
            'quotes.manage',
            'purchases.manage',
            'service.view',
            'warranty.create',
            'warranty.manage',
            'returns.manage',
        ],
        'cashier' => [
            'invoices.view',
            'invoices.create',
            'payments.view',
            'payments.create',
            'customers.view',
            'customers.manage',
            'inventory.view',
            'quotes.view',
            'quotes.manage',
            'service.view',
            'warranty.create',
        ],
    ];

    public static function ensurePermissionsExist(): void
    {
        if (! Schema::hasTable(config('permission.table_names.permissions', 'permissions'))) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSIONS) as $permission) {
            Permission::findOrCreate($permission, self::GUARD);
        }
    }

    public static function sync(): void
    {
        if (! Schema::hasTable(config('permission.table_names.roles', 'roles'))) {
            return;
        }

        self::ensurePermissionsExist();

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, self::GUARD);
            $role->syncPermissions($permissions);
        }
    }

    public static function ensureRoleExists(string $roleName): RoleContract
    {
        $role = Role::where('name', $roleName)->where('guard_name', self::GUARD)->first();
        if ($role !== null) {
            return $role;
        }

        self::sync();

        return Role::findByName($roleName, self::GUARD);
    }
}
