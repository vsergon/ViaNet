<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentTransaction extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'payment_id',
        'transaction_type',
        'request_id',
        'merchant_request_id',
        'checkout_request_id',
        'response_code',
        'response_message',
        'result_code',
        'result_desc',
        'request_payload',
        'response_payload',
        'processed_at',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'processed_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isSuccessful(): bool
    {
        return $this->response_code === '0' || $this->result_code === '0';
    }

    public function isFailed(): bool
    {
        return $this->response_code !== null && $this->response_code !== '0';
    }

    public function scopeForPayment($query, $paymentId)
    {
        return $query->where('payment_id', $paymentId);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('transaction_type', $type);
    }
}
