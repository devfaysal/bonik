<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('customers.view');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->is_active && $user->checkPermissionTo('customers.view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('customers.manage');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->is_active && $user->checkPermissionTo('customers.manage');
    }
}
