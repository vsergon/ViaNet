<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WifiSession extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'member_id',
        'device_mac',
        'device_name',
        'ip_address',
        'browser',
        'operating_system',
        'device_fingerprint',
        'login_method',
        'session_start',
        'session_end',
    ];

    protected function casts(): array
    {
        return [
            'session_start' => 'datetime',
            'session_end' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WifiSession $wifiSession): void {
            if (! $wifiSession->member_id) {
                return;
            }

            $memberExistsInTenant = Member::withoutGlobalScopes()
                ->whereKey($wifiSession->member_id)
                ->where('organization_id', $wifiSession->organization_id)
                ->exists();

            if (! $memberExistsInTenant) {
                throw new \InvalidArgumentException('Member must belong to the same organization as the wifi session.');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function adImpressions(): HasMany
    {
        return $this->hasMany(AdImpression::class);
    }

    public function adClicks(): HasMany
    {
        return $this->hasMany(AdClick::class);
    }

    public function termsAcceptances(): HasMany
    {
        return $this->hasMany(TermsAcceptance::class);
    }

    public function portalActivityLogs(): HasMany
    {
        return $this->hasMany(PortalActivityLog::class);
    }
}
