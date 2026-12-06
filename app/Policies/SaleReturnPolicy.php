<?php

namespace App\Policies;

use App\Models\SaleReturn;
use App\Models\User;

class SaleReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('service.view');
    }

    public function view(User $user, SaleReturn $saleReturn): bool
    {
        return $user->is_active && $user->checkPermissionTo('service.view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('returns.manage');
    }

    public function release(User $user, SaleReturn $saleReturn): bool
    {
        return $user->is_active && $user->checkPermissionTo('returns.manage');
    }
}
