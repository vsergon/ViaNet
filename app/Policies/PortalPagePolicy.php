<?php

namespace App\Policies;

use App\Models\PortalPage;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PortalPagePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isOrganizationAdmin() || $user->isSuperAdmin();
    }

    public function view(User $user, PortalPage $page): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $page->organization_id;
    }

    public function create(User $user): bool
    {
        return $user->isOrganizationAdmin();
    }

    public function update(User $user, PortalPage $page): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $page->organization_id;
    }

    public function delete(User $user, PortalPage $page): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $page->organization_id;
    }
}
