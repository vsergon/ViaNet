<?php

namespace App\Data;

use App\Models\Organization;
use App\Models\OrganizationSetting;
use Illuminate\Support\Facades\Storage;

/**
 * Branding tokens consumed by the captive portal experience UI.
 */
final readonly class PortalBranding
{
    public function __construct(
        public string $organizationName,
        public ?string $logoUrl,
        public ?string $bannerUrl,
        public string $primaryColor,
        public string $secondaryColor,
        public string $accentColor,
        public string $cardStyle,
        public string $industryTheme,
    ) {}

    public static function fromOrganization(Organization $organization): self
    {
        $settings = $organization->organizationSetting;

        return new self(
            organizationName: $organization->name,
            logoUrl: self::resolveAssetUrl($settings?->logo ?? $organization->logo),
            bannerUrl: self::resolveAssetUrl($settings?->banner),
            primaryColor: $settings?->primary_color ?? '#2563eb',
            secondaryColor: $settings?->secondary_color ?? '#1d4ed8',
            accentColor: $settings?->primary_color ?? '#2563eb',
            cardStyle: 'modern',
            industryTheme: $organization->category ?? 'default',
        );
    }

    private static function resolveAssetUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
