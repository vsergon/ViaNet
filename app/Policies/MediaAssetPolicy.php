<?php

namespace App\Policies;

use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MediaAssetPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isOrganizationAdmin() || $user->isSuperAdmin();
    }

    public function view(User $user, MediaAsset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $asset->organization_id;
    }

    public function create(User $user): bool
    {
        return $user->isOrganizationAdmin();
    }

    public function update(User $user, MediaAsset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $asset->organization_id;
    }

    public function delete(User $user, MediaAsset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $asset->organization_id;
    }
}
