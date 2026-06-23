<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use App\Models\Traits\RecordsAuditLog;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, RecordsAuditLog, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'member_group_id',
        'member_number',
        'full_name',
        'email',
        'phone',
        'password',
        'member_type',
        'status',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Member $member): void {
            if (! $member->member_group_id) {
                return;
            }

            $groupExistsInTenant = MemberGroup::withoutGlobalScopes()
                ->whereKey($member->member_group_id)
                ->where('organization_id', $member->organization_id)
                ->exists();

            if (! $groupExistsInTenant) {
                throw new \InvalidArgumentException('Member group must belong to the same organization as the member.');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function memberGroup(): BelongsTo
    {
        return $this->belongsTo(MemberGroup::class);
    }

    public function wifiSessions(): HasMany
    {
        return $this->hasMany(WifiSession::class);
    }

    public function portalActivityLogs(): HasMany
    {
        return $this->hasMany(PortalActivityLog::class);
    }

    public function validatePassword(string $password): bool
    {
        return \Illuminate\Support\Facades\Hash::check($password, $this->password);
    }
}
