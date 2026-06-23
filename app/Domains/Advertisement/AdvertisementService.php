<?php

namespace App\Domains\Advertisement;

use App\Models\Advertisement;

class AdvertisementService
{
    public function getActiveAdvertisements(int $organizationId): \Illuminate\Database\Eloquent\Collection
    {
        return Advertisement::where('organization_id', $organizationId)
            ->where('status', 'active')
            ->get();
    }

    public function getRandomAdvertisement(int $organizationId): ?Advertisement
    {
        return Advertisement::where('organization_id', $organizationId)
            ->where('status', 'active')
            ->inRandomOrder()
            ->first();
    }
}
