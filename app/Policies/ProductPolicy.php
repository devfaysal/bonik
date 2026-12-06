<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('inventory.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->is_active && $user->checkPermissionTo('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('inventory.manage');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->is_active && $user->checkPermissionTo('inventory.manage');
    }

    public function adjustStock(User $user, Product $product): bool
    {
        return $user->is_active && $user->checkPermissionTo('inventory.manage');
    }
}
