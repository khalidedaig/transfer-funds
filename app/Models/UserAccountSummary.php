<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAccountSummary extends Model
{
    // This is a database view, not a regular table
    protected $table = 'user_account_summary';

    // Views are read-only, so disable timestamps
    public $timestamps = false;

    // Since it's a view, prevent any insert/update/delete operations
    public $incrementing = false;

    protected $primaryKey = 'user_id';

    protected $casts = [
        'user_id' => 'integer',
        'current_balance' => 'decimal:2',
        'total_sent' => 'decimal:2',
        'transactions_sent' => 'integer',
        'total_received' => 'decimal:2',
        'transactions_received' => 'integer',
        'total_transaction_volume' => 'decimal:2',
        'total_transactions' => 'integer',
        'total_fees_paid' => 'decimal:2',
        'large_transactions_sent' => 'integer',
        'large_transactions_received' => 'integer',
        'last_transaction_at' => 'datetime',
    ];

    /**
     * Scope to get VIP accounts
     */
    public function scopeVip($query)
    {
        return $query->where('account_tier', 'VIP');
    }

    /**
     * Scope to get Premium accounts
     */
    public function scopePremium($query)
    {
        return $query->where('account_tier', 'Premium');
    }

    /**
     * Scope to get active accounts (with at least one transaction)
     */
    public function scopeActive($query)
    {
        return $query->where('total_transactions', '>', 0);
    }

    /**
     * Scope to order by transaction volume
     */
    public function scopeTopTransactors($query, $limit = 10)
    {
        return $query->orderByDesc('total_transaction_volume')->limit($limit);
    }
}
