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

    public const STAFF_GRANTS = [
        'inventory.manage' => 'Manage products and stock',
        'purchases.manage' => 'Manage purchases and supplier payments',
        'returns.manage' => 'Post returns and refunds',
        'warranty.manage' => 'Update warranty claims',
        'profit.view' => 'View profit reports',
    ];

    /** @var array<string, list<string>> */
    public const ROLE_PERMISSIONS = [
        'administrator' => [
            'staff.manage',
            'settings.manage',
            'inventory.manage',
            'purchases.manage',
            'returns.manage',
            'warranty.manage',
            'profit.view',
        ],
        'manager' => [
            'inventory.manage',
            'purchases.manage',
            'returns.manage',
            'warranty.manage',
            'profit.view',
        ],
        'cashier' => [],
    ];

    public static function sync(): void
    {
        if (! Schema::hasTable(config('permission.table_names.roles', 'roles'))) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = collect(self::ROLE_PERMISSIONS)->flatten()->unique()->values();
        foreach ($allPermissions as $permission) {
            Permission::findOrCreate($permission, self::GUARD);
        }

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
