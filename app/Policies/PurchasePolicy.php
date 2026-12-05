<?php

namespace App\Policies;

use App\Models\Purchase;
use App\Models\User;

class PurchasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('purchases.manage');
    }

    public function view(User $user, Purchase $purchase): bool
    {
        return $user->is_active && $user->checkPermissionTo('purchases.manage');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('purchases.manage');
    }

    public function bill(User $user, Purchase $purchase): bool
    {
        return $user->is_active && $user->checkPermissionTo('purchases.manage');
    }

    public function pay(User $user, Purchase $purchase): bool
    {
        return $user->is_active && $user->checkPermissionTo('purchases.manage');
    }
}
