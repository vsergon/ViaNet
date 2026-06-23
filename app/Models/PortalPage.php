<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use App\Models\Traits\RecordsAuditLog;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortalPage extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, RecordsAuditLog, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'page_name',
        'page_type',
        'content',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
