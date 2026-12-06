<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarrantyClaim;

class WarrantyClaimPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('service.view');
    }

    public function view(User $user, WarrantyClaim $claim): bool
    {
        return $user->is_active && $user->checkPermissionTo('service.view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('warranty.create');
    }

    public function update(User $user, WarrantyClaim $claim): bool
    {
        return $user->is_active && $user->checkPermissionTo('warranty.manage');
    }
}
