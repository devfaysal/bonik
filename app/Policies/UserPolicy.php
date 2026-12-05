<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole('administrator') && $user->checkPermissionTo('staff.manage');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasRole('administrator') && $user->checkPermissionTo('staff.manage');
    }

    public function update(User $user, User $staff): bool
    {
        return $user->is_active && $user->hasRole('administrator') && $user->checkPermissionTo('staff.manage') && ! $user->is($staff);
    }
}
