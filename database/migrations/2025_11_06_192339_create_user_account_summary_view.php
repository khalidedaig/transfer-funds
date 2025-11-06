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
            CREATE VIEW user_account_summary AS
            SELECT
                u.id AS user_id,
                u.name,
                u.email,
                u.balance AS current_balance,
                COALESCE(sent.total_sent, 0) AS total_sent,
                COALESCE(sent.transaction_count_sent, 0) AS transactions_sent,
                COALESCE(received.total_received, 0) AS total_received,
                COALESCE(received.transaction_count_received, 0) AS transactions_received,
                COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0) AS total_transaction_volume,
                COALESCE(sent.transaction_count_sent, 0) + COALESCE(received.transaction_count_received, 0) AS total_transactions,
                COALESCE(sent.total_fees_paid, 0) AS total_fees_paid,
                COALESCE(sent.large_transactions_sent, 0) AS large_transactions_sent,
                COALESCE(received.large_transactions_received, 0) AS large_transactions_received,
                COALESCE(sent.last_sent_at, received.last_received_at) AS last_transaction_at,
                CASE
                    WHEN COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0) >= 1000 THEN 'VIP'
                    WHEN COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0) >= 500 THEN 'Premium'
                    WHEN COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0) >= 100 THEN 'Standard'
                    ELSE 'Basic'
                END AS account_tier
            FROM users u
            LEFT JOIN (
                SELECT
                    from_user_id,
                    SUM(amount) AS total_sent,
                    COUNT(*) AS transaction_count_sent,
                    SUM(transaction_fee) AS total_fees_paid,
                    SUM(is_large_transaction) AS large_transactions_sent,
                    MAX(created_at) AS last_sent_at
                FROM transaction_logs
                WHERE status = 'completed'
                GROUP BY from_user_id
            ) AS sent ON u.id = sent.from_user_id
            LEFT JOIN (
                SELECT
                    to_user_id,
                    SUM(amount) AS total_received,
                    COUNT(*) AS transaction_count_received,
                    SUM(is_large_transaction) AS large_transactions_received,
                    MAX(created_at) AS last_received_at
                FROM transaction_logs
                WHERE status = 'completed'
                GROUP BY to_user_id
            ) AS received ON u.id = received.to_user_id;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS user_account_summary;');
    }
};
