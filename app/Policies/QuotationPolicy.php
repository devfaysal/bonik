<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('quotes.view');
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return $user->is_active && $user->checkPermissionTo('quotes.view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('quotes.manage');
    }

    public function accept(User $user, Quotation $quotation): bool
    {
        return $user->is_active && $user->checkPermissionTo('quotes.manage');
    }

    public function convert(User $user, Quotation $quotation): bool
    {
        return $user->is_active
            && $user->checkPermissionTo('quotes.manage')
            && $user->checkPermissionTo('invoices.create');
    }
}
