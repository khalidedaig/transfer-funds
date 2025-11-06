<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\TransactionLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LargeDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * This seeder creates a large dataset for realistic performance benchmarking:
     * - 100 users
     * - 10,000 transactions
     */
    public function run(): void
    {
        $this->command->info('🚀 Starting large database seeding...');
        $startTime = microtime(true);

        // Disable foreign key checks for faster inserts
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $this->seedUsers();
        $this->seedTransactions();

        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $elapsed = round(microtime(true) - $startTime, 2);
        $this->command->info("✅ Seeding completed in {$elapsed}s");
    }

    /**
     * Seed 100 users with random balances
     */
    private function seedUsers(): void
    {
        $this->command->info('👥 Creating 100 users...');

        $users = [];
        $batchSize = 100;

        for ($i = 1; $i <= 100; $i++) {
            $users[] = [
                'name' => "User {$i}",
                'email' => "user{$i}@lockbank.test",
                'password' => Hash::make('password'),
                'balance' => rand(0, 10000) / 10, // Random balance between $0 and $1000
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Batch insert for performance
        DB::table('users')->insert($users);

        $this->command->info('✓ Created 100 users');
    }

    /**
     * Seed 10,000 transactions with realistic data
     */
    private function seedTransactions(): void
    {
        $this->command->info('💸 Creating 10,000 transactions...');

        $userIds = DB::table('users')->pluck('id')->toArray();
        $statuses = ['completed', 'failed', 'pending'];
        $statusWeights = [85, 13, 2]; // 85% completed, 13% failed, 2% pending

        $transactions = [];
        $batchSize = 500;
        $totalTransactions = 10000;

        for ($i = 0; $i < $totalTransactions; $i++) {
            $fromUserId = $userIds[array_rand($userIds)];
            $toUserId = $userIds[array_rand($userIds)];

            // Ensure sender and receiver are different
            while ($fromUserId === $toUserId) {
                $toUserId = $userIds[array_rand($userIds)];
            }

            $amount = $this->generateRealisticAmount();
            $status = $this->weightedRandomStatus($statuses, $statusWeights);

            // Get user balances (simulated)
            $fromBalance = rand(0, 10000) / 10;
            $toBalance = rand(0, 10000) / 10;

            if ($status === 'completed') {
                $fromBalanceAfter = $fromBalance - $amount;
                $toBalanceAfter = $toBalance + $amount;
            } else {
                // Failed/pending transactions don't change balances
                $fromBalanceAfter = $fromBalance;
                $toBalanceAfter = $toBalance;
            }

            $transactions[] = [
                'from_user_id' => $fromUserId,
                'to_user_id' => $toUserId,
                'amount' => $amount,
                'from_balance_before' => $fromBalance,
                'from_balance_after' => $fromBalanceAfter,
                'to_balance_before' => $toBalance,
                'to_balance_after' => $toBalanceAfter,
                'status' => $status,
                'created_at' => now()->subDays(rand(0, 90))->subHours(rand(0, 23)),
                'updated_at' => now()->subDays(rand(0, 90))->subHours(rand(0, 23)),
            ];

            // Insert in batches for better performance
            if (count($transactions) >= $batchSize) {
                DB::table('transaction_logs')->insert($transactions);
                $transactions = [];
                $this->command->info("  → Inserted " . (($i + 1) / 100) . "% transactions...");
            }
        }

        // Insert remaining transactions
        if (!empty($transactions)) {
            DB::table('transaction_logs')->insert($transactions);
        }

        $this->command->info('✓ Created 10,000 transactions');

        // Show distribution
        $completed = round((85 * $totalTransactions) / 100);
        $failed = round((13 * $totalTransactions) / 100);
        $pending = round((2 * $totalTransactions) / 100);

        $this->command->line("  • Completed: ~{$completed}");
        $this->command->line("  • Failed: ~{$failed}");
        $this->command->line("  • Pending: ~{$pending}");
    }

    /**
     * Generate realistic transaction amounts
     */
    private function generateRealisticAmount(): float
    {
        $rand = rand(1, 100);

        if ($rand <= 60) {
            // 60% small transactions ($1 - $50)
            return rand(100, 5000) / 100;
        } elseif ($rand <= 85) {
            // 25% medium transactions ($50 - $200)
            return rand(5000, 20000) / 100;
        } elseif ($rand <= 95) {
            // 10% large transactions ($200 - $500)
            return rand(20000, 50000) / 100;
        } else {
            // 5% very large transactions ($500 - $2000)
            return rand(50000, 200000) / 100;
        }
    }

    /**
     * Get weighted random status
     */
    private function weightedRandomStatus(array $statuses, array $weights): string
    {
        $rand = rand(1, array_sum($weights));
        $sum = 0;

        foreach ($statuses as $index => $status) {
            $sum += $weights[$index];
            if ($rand <= $sum) {
                return $status;
            }
        }

        return $statuses[0];
    }
}
