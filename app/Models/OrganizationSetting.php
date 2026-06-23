<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use App\Models\Traits\RecordsAuditLog;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationSetting extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, RecordsAuditLog, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'portal_mode',
        'authentication_mode',
        'ad_required',
        'session_duration_minutes',
        'returning_visitor_grace_minutes',
        'primary_color',
        'secondary_color',
        'logo',
        'banner',
        'ad_enabled',
        'analytics_enabled',
    ];

    protected function casts(): array
    {
        return [
            'ad_enabled' => 'boolean',
            'analytics_enabled' => 'boolean',
            'ad_required' => 'boolean',
            'session_duration_minutes' => 'integer',
            'returning_visitor_grace_minutes' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
