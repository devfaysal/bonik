<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole('administrator') && $user->checkPermissionTo('roles.manage');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasRole('administrator') && $user->checkPermissionTo('roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->is_active
            && $user->hasRole('administrator')
            && $user->checkPermissionTo('roles.manage')
            && $role->name !== 'administrator';
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->is_active
            && $user->hasRole('administrator')
            && $user->checkPermissionTo('roles.manage')
            && ! array_key_exists($role->name, User::ROLES);
    }
}
