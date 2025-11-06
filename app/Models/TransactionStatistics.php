<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionStatistics extends Model
{
    // This is a database view, not a regular table
    protected $table = 'transaction_statistics';

    // Views are read-only, so disable timestamps
    public $timestamps = false;

    // Since it's a view, prevent any insert/update/delete operations
    public $incrementing = false;

    protected $casts = [
        'total_users' => 'integer',
        'completed_transactions' => 'integer',
        'failed_transactions' => 'integer',
        'pending_transactions' => 'integer',
        'total_transactions' => 'integer',
        'total_volume' => 'decimal:2',
        'total_fees_collected' => 'decimal:2',
        'large_transactions_count' => 'integer',
        'average_transaction_amount' => 'decimal:2',
        'largest_transaction_amount' => 'decimal:2',
        'smallest_transaction_amount' => 'decimal:2',
    ];

    /**
     * Get the statistics as a single row
     */
    public static function get()
    {
        return static::query()->first();
    }
}
