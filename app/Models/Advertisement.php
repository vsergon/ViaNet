<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use App\Models\Traits\RecordsAuditLog;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Advertisement extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, RecordsAuditLog, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'title',
        'description',
        'media_type',
        'file_path',
        'duration_seconds',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class, 'campaign_advertisements')
            ->withPivotValue('organization_id', $this->organization_id);
    }

    public function attachCampaign(Campaign $campaign): void
    {
        if ($campaign->organization_id !== $this->organization_id) {
            throw new \InvalidArgumentException('Campaign must belong to the same organization as the advertisement.');
        }

        $this->campaigns()->attach($campaign->getKey(), [
            'organization_id' => $this->organization_id,
        ]);
    }

    public function adImpressions(): HasMany
    {
        return $this->hasMany(AdImpression::class);
    }

    public function adClicks(): HasMany
    {
        return $this->hasMany(AdClick::class);
    }
}
