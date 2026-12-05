<?php

namespace App\Policies;

use App\Models\User;

class BusinessSettingPolicy
{
    public function manage(User $user): bool
    {
        return $user->is_active && $user->checkPermissionTo('settings.manage');
    }
}
