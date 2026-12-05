<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarrantyClaim;

class WarrantyClaimPolicy
{
    public function update(User $user, WarrantyClaim $claim): bool
    {
        return $user->is_active && $user->checkPermissionTo('warranty.manage');
    }
}
