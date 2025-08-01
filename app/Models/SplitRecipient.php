<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SplitRecipient extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_split_id',
        'stripe_account_id',
        'amount',
        'currency',
        'country',
        'recipient_name',
        'recipient_email',
        'transfer_id',
        'transfer_status',
        'percentage',
        'metadata'
    ];

    protected $casts = [
        'amount' => 'integer',
        'percentage' => 'decimal:2',
        'metadata' => 'array'
    ];

    /**
     * Get the payment split that owns this recipient
     */
    public function paymentSplit(): BelongsTo
    {
        return $this->belongsTo(PaymentSplit::class);
    }

    /**
     * Get amount in human readable format
     */
    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount / 100, 2);
    }

    /**
     * Check if transfer is completed
     */
    public function isTransferCompleted(): bool
    {
        return $this->transfer_status === 'paid';
    }
}