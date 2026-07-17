<?php

namespace App\Domains\Portal;

use App\Data\PortalBranding;
use App\Models\Notice;
use App\Models\Organization;
use App\Models\PortalPage;
use Illuminate\Database\Eloquent\Collection;

class PortalService
{
    public function brandingFor(Organization $organization): PortalBranding
    {
        return PortalBranding::fromOrganization($organization);
    }

    public function getPageByType(Organization $organization, string $pageType): ?PortalPage
    {
        return PortalPage::where('organization_id', $organization->id)
            ->where('page_type', $pageType)
            ->where('status', 'active')
            ->first();
    }

    public function getHomePage(Organization $organization): ?PortalPage
    {
        foreach (['splash', 'landing', 'custom'] as $pageType) {
            $page = $this->getPageByType($organization, $pageType);

            if ($page) {
                return $page;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Notice>
     */
    public function getPublishedNotices(Organization $organization, int $limit = 5): Collection
    {
        return Notice::withoutGlobalScopes()
            ->where('organization_id', $organization->id)
            ->published()
            ->byPriority()
            ->limit($limit)
            ->get();
    }

    public function getActivePages(Organization $organization): Collection
    {
        return PortalPage::where('organization_id', $organization->id)
            ->where('status', 'active')
            ->get();
    }

    public function getPageForStep(Organization $organization, string $step): ?PortalPage
    {
        $map = [
            'terms' => 'terms',
            'success' => 'success',
            'ad' => 'ad',
            'login' => 'login',
        ];

        return isset($map[$step])
            ? $this->getPageByType($organization, $map[$step])
            : null;
    }
}
