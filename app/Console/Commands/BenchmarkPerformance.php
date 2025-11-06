<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\TransactionLog;
use App\Models\TransactionStatistics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BenchmarkPerformance extends Command
{
    protected $signature = 'benchmark:performance {--iterations=100}';
    protected $description = 'Benchmark performance: Generated Columns vs Classic Methods, Views vs Calculations';

    private $iterations;

    public function handle()
    {
        $this->iterations = (int) $this->option('iterations');

        $this->info("🚀 Performance Benchmark");
        $this->info("Running {$this->iterations} iterations for each test\n");

        // Benchmark 1: Generated Columns vs Classic Calculations
        $this->info("📊 TEST 1: Generated Columns vs Classic Calculations");
        $this->line("─────────────────────────────────────────────────");
        $this->benchmarkGeneratedColumns();

        $this->line("");

        // Benchmark 2: Database View vs Multiple Queries
        $this->info("📊 TEST 2: Database View vs Multiple Queries");
        $this->line("─────────────────────────────────────────────────");
        $this->benchmarkDatabaseView();

        $this->line("");
        $this->info("✅ Benchmark complete!");
    }

    private function benchmarkGeneratedColumns()
    {
        // Test 1: Generated Columns (Database)
        $this->info("Testing: Generated Columns (Database)...");
        $generatedStart = microtime(true);

        for ($i = 0; $i < $this->iterations; $i++) {
            TransactionLog::select([
                'transaction_fee',
                'net_amount',
                'is_large_transaction',
                'from_balance_change',
                'to_balance_change'
            ])->limit(100)->get();
        }

        $generatedTime = microtime(true) - $generatedStart;
        $generatedAvg = $generatedTime / $this->iterations;

        // Test 2: Classic Calculations (PHP)
        $this->info("Testing: Classic Calculations (PHP)...");
        $classicStart = microtime(true);

        for ($i = 0; $i < $this->iterations; $i++) {
            $transactions = TransactionLog::select([
                'amount',
                'from_balance_before',
                'from_balance_after',
                'to_balance_before',
                'to_balance_after'
            ])->limit(100)->get();

            // Calculate in PHP (simulating classic approach)
            foreach ($transactions as $transaction) {
                $fee = round($transaction->amount * 0.02, 2);
                $netAmount = $transaction->amount - $fee;
                $isLarge = $transaction->amount >= 100;
                $fromChange = $transaction->from_balance_after - $transaction->from_balance_before;
                $toChange = $transaction->to_balance_after - $transaction->to_balance_before;
            }
        }

        $classicTime = microtime(true) - $classicStart;
        $classicAvg = $classicTime / $this->iterations;

        // Results
        $improvement = (($classicTime - $generatedTime) / $classicTime) * 100;

        $this->table(
            ['Method', 'Total Time', 'Avg Time', 'Queries', 'Performance'],
            [
                [
                    'Generated Columns',
                    number_format($generatedTime, 4) . 's',
                    number_format($generatedAvg * 1000, 2) . 'ms',
                    '1 query',
                    '🚀 ' . number_format($improvement, 1) . '% faster'
                ],
                [
                    'Classic PHP Calculations',
                    number_format($classicTime, 4) . 's',
                    number_format($classicAvg * 1000, 2) . 'ms',
                    '1 query + PHP loops',
                    '🐢 baseline'
                ]
            ]
        );

        $this->line("💡 Generated columns are calculated at database level (C/C++)");
        $this->line("💡 PHP calculations require fetching data + iteration overhead");
    }

    private function benchmarkDatabaseView()
    {
        // Test 1: Database View (Single Query)
        $this->info("Testing: Database View (Single Query)...");

        DB::enableQueryLog();
        $viewStart = microtime(true);

        for ($i = 0; $i < $this->iterations; $i++) {
            TransactionStatistics::get();
        }

        $viewTime = microtime(true) - $viewStart;
        $viewAvg = $viewTime / $this->iterations;
        $viewQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Test 2: Multiple Queries (Classic Approach)
        $this->info("Testing: Multiple Queries (Classic Approach)...");

        DB::enableQueryLog();
        $multiStart = microtime(true);

        for ($i = 0; $i < $this->iterations; $i++) {
            // Simulate the old approach with multiple queries
            User::query()->count();
            TransactionLog::query()->where('status', 'completed')->count();
            TransactionLog::query()->where('status', 'failed')->count();
            TransactionLog::query()->where('status', 'completed')->sum('amount');
            TransactionLog::query()->where('status', 'completed')->sum('transaction_fee');
            TransactionLog::query()->where('is_large_transaction', 1)
                ->where('status', 'completed')
                ->count();
        }

        $multiTime = microtime(true) - $multiStart;
        $multiAvg = $multiTime / $this->iterations;
        $multiQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Results
        $improvement = (($multiTime - $viewTime) / $multiTime) * 100;
        $queryReduction = $multiQueries - $viewQueries;

        $this->table(
            ['Method', 'Total Time', 'Avg Time', 'Total Queries', 'Performance'],
            [
                [
                    'Database View',
                    number_format($viewTime, 4) . 's',
                    number_format($viewAvg * 1000, 2) . 'ms',
                    $viewQueries . ' queries',
                    '🚀 ' . number_format($improvement, 1) . '% faster'
                ],
                [
                    'Multiple Queries',
                    number_format($multiTime, 4) . 's',
                    number_format($multiAvg * 1000, 2) . 'ms',
                    $multiQueries . ' queries',
                    '🐢 baseline'
                ]
            ]
        );

        $this->line("💡 Database view executes 1 query vs {$queryReduction} queries");
        $this->line("💡 Reduced network round trips = faster response time");
        $this->line("💡 Database can optimize view execution internally");
    }
}
