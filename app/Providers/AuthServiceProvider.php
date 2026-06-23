<?php

namespace App\Providers;

use App\Models\Advertisement;
use App\Models\Campaign;
use App\Models\Member;
use App\Models\MemberGroup;
use App\Models\MediaAsset;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\PortalPage;
use App\Models\User;
use App\Models\WifiSession;
use App\Policies\AdvertisementPolicy;
use App\Policies\CampaignPolicy;
use App\Policies\MemberGroupPolicy;
use App\Policies\MemberPolicy;
use App\Policies\MediaAssetPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\OrganizationSettingPolicy;
use App\Policies\PortalPagePolicy;
use App\Policies\UserPolicy;
use App\Policies\WifiSessionPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Organization::class => OrganizationPolicy::class,
        User::class => UserPolicy::class,
        Member::class => MemberPolicy::class,
        MemberGroup::class => MemberGroupPolicy::class,
        Advertisement::class => AdvertisementPolicy::class,
        Campaign::class => CampaignPolicy::class,
        PortalPage::class => PortalPagePolicy::class,
        MediaAsset::class => MediaAssetPolicy::class,
        WifiSession::class => WifiSessionPolicy::class,
        OrganizationSetting::class => OrganizationSettingPolicy::class,
    ];

    public function boot(): void
    {
        //
    }
}
