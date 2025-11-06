<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionLog extends Model
{
    protected $fillable = [
        'from_user_id',
        'to_user_id',
        'amount',
        'from_balance_before',
        'from_balance_after',
        'to_balance_before',
        'to_balance_after',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'from_balance_before' => 'decimal:2',
        'from_balance_after' => 'decimal:2',
        'to_balance_before' => 'decimal:2',
        'to_balance_after' => 'decimal:2',
        'from_balance_change' => 'decimal:2',
        'to_balance_change' => 'decimal:2',
        'transaction_fee' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'is_large_transaction' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who sent the funds
     */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * Get the user who received the funds
     */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * Scope to get only large transactions
     */
    public function scopeLargeTransactions($query)
    {
        return $query->where('is_large_transaction', true);
    }

    /**
     * Scope to get transactions by user (sent or received)
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('from_user_id', $userId)
            ->orWhere('to_user_id', $userId);
    }

    /**
     * Scope to get completed transactions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
