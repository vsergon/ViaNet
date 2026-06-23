<?php

namespace App\Domains\Campaign;

use App\Models\Campaign;

class CampaignService
{
    public function getActiveCampaigns(int $organizationId): \Illuminate\Database\Eloquent\Collection
    {
        return Campaign::where('organization_id', $organizationId)
            ->where('status', 'active')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->with('advertisements')
            ->get();
    }

    public function getCampaignWithAds(int $campaignId): ?Campaign
    {
        return Campaign::with('advertisements')->find($campaignId);
    }
}
