<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('invoices.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->is_active && $user->checkPermissionTo('invoices.view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('invoices.create');
    }

    public function viewProfit(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('profit.view');
    }
}
