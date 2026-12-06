<?php

namespace App\Policies;

use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole('administrator') && $user->checkPermissionTo('audit.view');
    }
}
