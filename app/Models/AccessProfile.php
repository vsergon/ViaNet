<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use App\Models\Traits\RecordsAuditLog;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccessProfile extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, RecordsAuditLog, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'download_limit',
        'upload_limit',
        'session_limit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'download_limit' => 'integer',
            'upload_limit' => 'integer',
            'session_limit' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
