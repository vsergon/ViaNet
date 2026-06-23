<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CampaignPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isOrganizationAdmin() || $user->isSuperAdmin();
    }

    public function view(User $user, Campaign $campaign): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $campaign->organization_id;
    }

    public function create(User $user): bool
    {
        return $user->isOrganizationAdmin();
    }

    public function update(User $user, Campaign $campaign): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $campaign->organization_id;
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $campaign->organization_id;
    }
}
