<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MemberPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isOrganizationAdmin() || $user->isSuperAdmin();
    }

    public function view(User $user, Member $member): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $member->organization_id;
    }

    public function create(User $user): bool
    {
        return $user->isOrganizationAdmin();
    }

    public function update(User $user, Member $member): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $member->organization_id;
    }

    public function delete(User $user, Member $member): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->organization_id === $member->organization_id;
    }

    public function import(User $user): bool
    {
        return $user->isOrganizationAdmin();
    }
}
