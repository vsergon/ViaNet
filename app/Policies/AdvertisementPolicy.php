<?php

namespace App\Policies;

use App\Models\Advertisement;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdvertisementPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isOrganizationAdmin() || $user->isSuperAdmin();
    }

    public function view(User $user, Advertisement $advertisement): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $advertisement->organization_id;
    }

    public function create(User $user): bool
    {
        return $user->isOrganizationAdmin();
    }

    public function update(User $user, Advertisement $advertisement): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $advertisement->organization_id;
    }

    public function delete(User $user, Advertisement $advertisement): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $advertisement->organization_id;
    }
}
