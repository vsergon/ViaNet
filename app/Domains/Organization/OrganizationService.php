<?php

namespace App\Domains\Organization;

use App\Models\Organization;

class OrganizationService
{
    public function getOrganizationBySlug(string $slug): ?Organization
    {
        return Organization::where('slug', $slug)
            ->where('status', 'active')
            ->first();
    }

    public function getOrganizationWithSettings(string $slug): ?Organization
    {
        return Organization::where('slug', $slug)
            ->where('status', 'active')
            ->with('organizationSetting')
            ->first();
    }
}
