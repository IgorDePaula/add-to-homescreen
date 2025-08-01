<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentSplit extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_intent_id',
        'total_amount',
        'currency',
        'platform_fee_amount',
        'platform_fee_percentage',
        'customer_email',
        'customer_name',
        'payment_status',
        'stripe_transfer_group',
        'metadata'
    ];

    protected $casts = [
        'total_amount' => 'integer',
        'platform_fee_amount' => 'integer',
        'platform_fee_percentage' => 'decimal:2',
        'metadata' => 'array'
    ];

    /**
     * Get the split recipients for this payment
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(SplitRecipient::class);
    }

    /**
     * Get the payment status
     */
    public function getStatusAttribute(): string
    {
        return $this->payment_status;
    }

    /**
     * Check if payment is completed
     */
    public function isCompleted(): bool
    {
        return $this->payment_status === 'succeeded';
    }

    /**
     * Get total amount in human readable format
     */
    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->total_amount / 100, 2);
    }
}