<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'access_profile_id',
        'code',
        'name',
        'description',
        'duration_minutes',
        'data_limit_mb',
        'device_limit',
        'expires_at',
        'status',
        'used_by_wifi_session_id',
        'used_at',
        'generated_by',
        'metadata',
        'price',
        'currency',
        'is_paid_voucher',
        'is_active_for_purchase',
        'sort_order',
        'discount_percentage',
        'allows_ad_discount',
        'ad_discount_percentage',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'data_limit_mb' => 'integer',
        'device_limit' => 'integer',
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'metadata' => 'array',
        'price' => 'decimal:2',
        'is_paid_voucher' => 'boolean',
        'is_active_for_purchase' => 'boolean',
        'sort_order' => 'integer',
        'discount_percentage' => 'decimal:2',
        'allows_ad_discount' => 'boolean',
        'ad_discount_percentage' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Voucher $voucher) {
            if (! $voucher->code) {
                $voucher->code = self::generateCode();
            }
        });

        static::saving(function (Voucher $voucher) {
            if ($voucher->status === 'used' && ! $voucher->used_at) {
                $voucher->used_at = now();
            }

            if ($voucher->expires_at && $voucher->expires_at->isPast() && $voucher->status === 'active') {
                $voucher->status = 'expired';
            }
        });
    }

    public static function generateCode(int $length = 8): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $code;
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function accessProfile(): BelongsTo
    {
        return $this->belongsTo(AccessProfile::class);
    }

    public function usedBySession(): BelongsTo
    {
        return $this->belongsTo(WifiSession::class, 'used_by_wifi_session_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && 
               (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function isUsed(): bool
    {
        return $this->status === 'used';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired' || 
               ($this->expires_at && $this->expires_at->isPast());
    }

    public function isRevoked(): bool
    {
        return $this->status === 'revoked';
    }

    public function markAsUsed(WifiSession $session): void
    {
        $this->update([
            'status' => 'used',
            'used_by_wifi_session_id' => $session->id,
            'used_at' => now(),
        ]);
    }

    public function markAsExpired(): void
    {
        $this->update(['status' => 'expired']);
    }

    public function markAsRevoked(): void
    {
        $this->update(['status' => 'revoked']);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                      ->where(function ($q) {
                          $q->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                      });
    }

    public function scopeForOrganization($query, $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopeAvailableForPurchase($query)
    {
        return $query->where('is_paid_voucher', true)
                      ->where('is_active_for_purchase', true)
                      ->where('status', 'active')
                      ->where(function ($q) {
                          $q->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                      })
                      ->orderBy('sort_order');
    }

    public function getFinalPriceAttribute(): float
    {
        if (!$this->is_paid_voucher || !$this->price) {
            return 0;
        }

        if ($this->discount_percentage) {
            $discount = ($this->price * $this->discount_percentage) / 100;
            return max(0, $this->price - $discount);
        }

        return (float) $this->price;
    }

    public function getAdDiscountedPriceAttribute(): float
    {
        if (!$this->is_paid_voucher || !$this->price || !$this->allows_ad_discount) {
            return $this->final_price;
        }

        $discount = ($this->final_price * ($this->ad_discount_percentage ?? 0)) / 100;
        return max(0, $this->final_price - $discount);
    }

    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->final_price, 2) . ' ' . $this->currency;
    }

    public function getFormattedAdDiscountedPriceAttribute(): string
    {
        return number_format($this->ad_discounted_price, 2) . ' ' . $this->currency;
    }

    public function isAvailableForPurchase(): bool
    {
        return $this->is_paid_voucher &&
               $this->is_active_for_purchase &&
               $this->isActive() &&
               $this->price > 0;
    }

    public function supportsAdDiscount(): bool
    {
        return $this->is_paid_voucher && 
               $this->allows_ad_discount && 
               $this->ad_discount_percentage > 0;
    }
}
