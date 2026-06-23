<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationSetting;

class BrandingService
{
    public function getBranding(Organization $organization): array
    {
        $settings = $organization->organizationSetting;

        return [
            'logo' => $settings->logo ?? null,
            'banner' => $settings->banner ?? null,
            'primary_color' => $settings->primary_color ?? '#0D6EFD',
            'secondary_color' => $settings->secondary_color ?? '#0A58CA',
            'favicon' => $settings->favicon ?? null,
        ];
    }

    public function updateBranding(Organization $organization, array $data): OrganizationSetting
    {
        $settings = $organization->organizationSetting ?? new OrganizationSetting([
            'organization_id' => $organization->id,
        ]);

        $settings->fill([
            'logo' => $data['logo'] ?? $settings->logo,
            'banner' => $data['banner'] ?? $settings->banner,
            'primary_color' => $data['primary_color'] ?? $settings->primary_color ?? '#0D6EFD',
            'secondary_color' => $data['secondary_color'] ?? $settings->secondary_color ?? '#0A58CA',
            'favicon' => $data['favicon'] ?? $settings->favicon,
        ]);

        $settings->save();

        return $settings;
    }

    public function getCustomCSS(Organization $organization): string
    {
        $branding = $this->getBranding($organization);

        return <<<CSS
        :root {
            --primary-color: {$branding['primary_color']};
            --secondary-color: {$branding['secondary_color']};
        }
        
        .btn-primary {
            background-color: {$branding['primary_color']};
            border-color: {$branding['primary_color']};
        }
        
        .btn-primary:hover {
            background-color: {$branding['secondary_color']};
            border-color: {$branding['secondary_color']};
        }
        CSS;
    }

    public function applyBrandingToView(Organization $organization): void
    {
        $branding = $this->getBranding($organization);
        
        view()->share('branding', $branding);
        view()->share('customCSS', $this->getCustomCSS($organization));
    }
}
