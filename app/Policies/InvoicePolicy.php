<?php

namespace App\Policies;

use App\Models\User;

class InvoicePolicy
{
    public function viewProfit(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('profit.view');
    }
}
