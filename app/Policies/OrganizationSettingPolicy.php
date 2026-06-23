<?php

namespace App\Policies;

use App\Models\OrganizationSetting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrganizationSettingPolicy
{
    use HandlesAuthorization;

    public function view(User $user, OrganizationSetting $setting): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $setting->organization_id;
    }

    public function update(User $user, OrganizationSetting $setting): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $setting->organization_id;
    }
}
