<?php

namespace App\Domains\Portal;

use App\Models\Organization;
use App\Models\PortalPage;

class PortalService
{
    public function getPageByType(Organization $organization, string $pageType): ?PortalPage
    {
        return PortalPage::where('organization_id', $organization->id)
            ->where('page_type', $pageType)
            ->where('status', 'active')
            ->first();
    }

    public function getActivePages(Organization $organization): \Illuminate\Database\Eloquent\Collection
    {
        return PortalPage::where('organization_id', $organization->id)
            ->where('status', 'active')
            ->get();
    }
}
