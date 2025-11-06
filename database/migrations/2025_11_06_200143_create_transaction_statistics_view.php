<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement(<<<SQL
            CREATE VIEW transaction_statistics AS
            SELECT
                (SELECT COUNT(DISTINCT id) FROM users) AS total_users,
                (SELECT COUNT(*) FROM transaction_logs WHERE status = 'completed') AS completed_transactions,
                (SELECT COUNT(*) FROM transaction_logs WHERE status = 'failed') AS failed_transactions,
                (SELECT COUNT(*) FROM transaction_logs WHERE status = 'pending') AS pending_transactions,
                (SELECT COUNT(*) FROM transaction_logs) AS total_transactions,
                (SELECT COALESCE(SUM(amount), 0) FROM transaction_logs WHERE status = 'completed') AS total_volume,
                (SELECT COALESCE(SUM(transaction_fee), 0) FROM transaction_logs WHERE status = 'completed') AS total_fees_collected,
                (SELECT COUNT(*) FROM transaction_logs WHERE is_large_transaction = 1 AND status = 'completed') AS large_transactions_count,
                (SELECT COALESCE(AVG(amount), 0) FROM transaction_logs WHERE status = 'completed') AS average_transaction_amount,
                (SELECT MAX(amount) FROM transaction_logs WHERE status = 'completed') AS largest_transaction_amount,
                (SELECT MIN(amount) FROM transaction_logs WHERE status = 'completed') AS smallest_transaction_amount
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS transaction_statistics;');
    }
};
