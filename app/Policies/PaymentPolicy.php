<?php

namespace App\Policies;

use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('payments.view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('payments.create');
    }
}
