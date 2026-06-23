<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WifiSession;
use Illuminate\Auth\Access\HandlesAuthorization;

class WifiSessionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isOrganizationAdmin() || $user->isSuperAdmin();
    }

    public function view(User $user, WifiSession $session): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $session->organization_id;
    }

    public function create(User $user): bool
    {
        return false; // Created by portal, not admin
    }

    public function update(User $user, WifiSession $session): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $session->organization_id;
    }

    public function delete(User $user, WifiSession $session): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $session->organization_id;
    }

    public function terminate(User $user, WifiSession $session): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $session->organization_id;
    }
}
