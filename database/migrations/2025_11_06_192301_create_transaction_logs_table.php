<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('to_user_id')->constrained('users')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->decimal('from_balance_before', 10, 2);
            $table->decimal('from_balance_after', 10, 2);
            $table->decimal('to_balance_before', 10, 2);
            $table->decimal('to_balance_after', 10, 2);
            $table->enum('status', ['pending', 'completed', 'failed'])->default('completed');
            $table->timestamps();

            // Generated column: Calculate the balance change for sender
            $table->decimal('from_balance_change', 10, 2)
                ->storedAs('from_balance_after - from_balance_before');

            // Generated column: Calculate the balance change for receiver
            $table->decimal('to_balance_change', 10, 2)
                ->storedAs('to_balance_after - to_balance_before');

            // Generated column: Calculate transaction fee (2% of amount)
            $table->decimal('transaction_fee', 10, 2)
                ->storedAs('ROUND(amount * 0.02, 2)');

            // Generated column: Net amount after fee
            $table->decimal('net_amount', 10, 2)
                ->storedAs('amount - ROUND(amount * 0.02, 2)');

            // Generated column: Is this a large transaction (over 100)
            $table->boolean('is_large_transaction')
                ->storedAs('CASE WHEN amount >= 100 THEN 1 ELSE 0 END');

            // Indexes for common queries
            $table->index(['from_user_id', 'created_at']);
            $table->index(['to_user_id', 'created_at']);
            $table->index('is_large_transaction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_logs');
    }
};
