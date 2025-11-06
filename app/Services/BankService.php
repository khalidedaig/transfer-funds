<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\TransactionLog;
use Illuminate\Support\Facades\DB;

class BankService
{
    public static function transferFunds(int $from, int $to, float $amount)
    {
        return DB::transaction(function () use ($from, $to, $amount) {
            $fromUser = User::query()->lockForUpdate()->findOrFail($from);
            $toUser = User::query()->lockForUpdate()->findOrFail($to);

            if ($fromUser->balance < $amount) {
                // Log failed transaction
                TransactionLog::create([
                    'from_user_id' => $fromUser->id,
                    'to_user_id' => $toUser->id,
                    'amount' => $amount,
                    'from_balance_before' => $fromUser->balance,
                    'from_balance_after' => $fromUser->balance,
                    'to_balance_before' => $toUser->balance,
                    'to_balance_after' => $toUser->balance,
                    'status' => 'failed',
                ]);

                return false;
            }

            // Capture balances before transaction
            $fromBalanceBefore = $fromUser->balance;
            $toBalanceBefore = $toUser->balance;

            // Perform the transfer
            $fromUser->update(['balance' => $fromUser->balance - $amount]);
            $toUser->update(['balance' => $toUser->balance + $amount]);

            // Refresh to get updated balances
            $fromUser->refresh();
            $toUser->refresh();

            // Log successful transaction
            // The generated columns (transaction_fee, net_amount, is_large_transaction, etc.)
            // will be automatically calculated by the database
            TransactionLog::create([
                'from_user_id' => $fromUser->id,
                'to_user_id' => $toUser->id,
                'amount' => $amount,
                'from_balance_before' => $fromBalanceBefore,
                'from_balance_after' => $fromUser->balance,
                'to_balance_before' => $toBalanceBefore,
                'to_balance_after' => $toUser->balance,
                'status' => 'completed',
            ]);

            return true;
        });
    }
}
