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
use Illuminate\Support\Facades\Crypt;

class Router extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, RecordsAuditLog, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'ip_address',
        'api_port',
        'username',
        'password_encrypted',
        'location',
        'status',
        'last_seen_at',
        'metadata',
    ];

    protected $casts = [
        'api_port' => 'integer',
        'last_seen_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Router $router) {
            if ($router->password_encrypted && ! $router->isEncrypted($router->password_encrypted)) {
                $router->password_encrypted = Crypt::encryptString($router->password_encrypted);
            }
        });

        static::updating(function (Router $router) {
            if ($router->isDirty('password_encrypted') && ! $router->isEncrypted($router->password_encrypted)) {
                $router->password_encrypted = Crypt::encryptString($router->password_encrypted);
            }
        });
    }

    protected function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function wifiSessions(): HasMany
    {
        return $this->hasMany(WifiSession::class);
    }

    public function getPasswordAttribute(): string
    {
        return Crypt::decryptString($this->password_encrypted);
    }

    public function setPasswordAttribute(string $value): void
    {
        $this->password_encrypted = Crypt::encryptString($value);
    }

    public function isOnline(): bool
    {
        return $this->status === 'online';
    }

    public function markAsOnline(): void
    {
        $this->update([
            'status' => 'online',
            'last_seen_at' => now(),
        ]);
    }

    public function markAsOffline(): void
    {
        $this->update([
            'status' => 'offline',
        ]);
    }

    public function markAsError(): void
    {
        $this->update([
            'status' => 'error',
        ]);
    }
}
