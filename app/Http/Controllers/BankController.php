<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\TransactionLog;
use App\Models\UserAccountSummary;
use App\Models\TransactionStatistics;
use App\Services\BankService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;

class BankController extends Controller
{
    public function dashboard()
    {
        // Get account summaries using the database view
        $accountSummaries = UserAccountSummary::all();

        // Get recent transactions using generated columns
        $recentTransactions = TransactionLog::with(['fromUser', 'toUser'])
            ->latest()
            ->limit(10)
            ->get();

        // Get all statistics from the database view
        $stats = TransactionStatistics::get();

        return view('dashboard', compact(
            'accountSummaries',
            'recentTransactions',
            'stats'
        ));
    }

    public function transferForm()
    {
        // Get all users for sender and beneficiary selection
        $users = User::all();

        return view('transfer', compact('users'));
    }

    public function transferFunds(Request $request) {
        $validated = $request->validate([
            'sender' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
            'beneficiary' => 'required|array|min:1',
            'beneficiary.*' => 'exists:users,id|different:sender',
        ]);

        $amount = (float) $validated['amount'];
        $from = (int) $validated['sender'];

        // Check if sender has sufficient balance
        $sender = User::find($from);
        $totalRequired = $amount * count($validated['beneficiary']);

        if ($sender->balance < $totalRequired) {
            // Log all failed transaction attempts
            DB::transaction(function () use ($validated, $from, $amount, $sender) {
                foreach ($validated['beneficiary'] as $beneficiaryId) {
                    $beneficiary = User::find($beneficiaryId);

                    TransactionLog::create([
                        'from_user_id' => $from,
                        'to_user_id' => $beneficiaryId,
                        'amount' => $amount,
                        'from_balance_before' => $sender->balance,
                        'from_balance_after' => $sender->balance,
                        'to_balance_before' => $beneficiary->balance,
                        'to_balance_after' => $beneficiary->balance,
                        'status' => 'failed',
                    ]);
                }
            });

            return back()->with('error', "Insufficient balance. You need $" . number_format($totalRequired, 2) . " but only have $" . number_format($sender->balance, 2));
        }

        $tasks = [];

        foreach ($validated['beneficiary'] as $beneficiaryId) {
            $tasks[] = function () use ($from, $beneficiaryId, $amount) {
                try {
                    return [
                        'success' => BankService::transferFunds($from, (int) $beneficiaryId, $amount),
                        'beneficiary_id' => $beneficiaryId,
                        'error' => null,
                    ];
                } catch (\Exception $e) {
                    return [
                        'success' => false,
                        'beneficiary_id' => $beneficiaryId,
                        'error' => $e->getMessage(),
                    ];
                }
            };
        }

        $results = Concurrency::driver('sync')->run($tasks);

        // Determine if all successful
        $allSuccess = collect($results)->every(fn($r) => $r['success']);
        $message = $allSuccess
            ? 'All transfers completed successfully!'
            : 'Some transfers failed. Please check the details below.';

        return redirect()->route('transfer')->with([
            'results' => $results,
            'message' => $message,
            'message_type' => $allSuccess ? 'success' : 'warning'
        ]);
    }

    /**
     * Display benchmark results
     */
    public function benchmark(Request $request)
    {
        // Get iterations from request, default to 50, min 10, max 1000
        $iterations = (int) $request->input('iterations', 50);
        $iterations = max(10, min(1000, $iterations));

        // Benchmark 1: Generated Columns
        $generatedStart = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            TransactionLog::select(['transaction_fee', 'net_amount', 'is_large_transaction'])
                ->limit(50)->get();
        }
        $generatedTime = (microtime(true) - $generatedStart) * 1000; // Convert to ms

        // Benchmark 2: Classic PHP Calculations
        $classicStart = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            $transactions = TransactionLog::select(['amount'])->limit(50)->get();
            foreach ($transactions as $transaction) {
                $fee = round($transaction->amount * 0.02, 2);
                $netAmount = $transaction->amount - $fee;
                $isLarge = $transaction->amount >= 100;
            }
        }
        $classicTime = (microtime(true) - $classicStart) * 1000;

        // Benchmark 3: Database View
        $viewStart = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            TransactionStatistics::get();
        }
        $viewTime = (microtime(true) - $viewStart) * 1000;

        // Benchmark 4: Multiple Queries
        $multiStart = microtime(true);
        for ($i = 0; $i < $iterations; $i++) {
            User::count();
            TransactionLog::where('status', 'completed')->count();
            TransactionLog::where('status', 'failed')->count();
            TransactionLog::where('status', 'completed')->sum('amount');
        }
        $multiTime = (microtime(true) - $multiStart) * 1000;

        $benchmarks = [
            'generated_columns' => [
                'time' => $generatedTime,
                'avg' => $generatedTime / $iterations,
                'improvement' => (($classicTime - $generatedTime) / $classicTime) * 100,
            ],
            'classic_calculations' => [
                'time' => $classicTime,
                'avg' => $classicTime / $iterations,
            ],
            'database_view' => [
                'time' => $viewTime,
                'avg' => $viewTime / $iterations,
                'improvement' => (($multiTime - $viewTime) / $multiTime) * 100,
            ],
            'multiple_queries' => [
                'time' => $multiTime,
                'avg' => $multiTime / $iterations,
            ],
            'iterations' => $iterations,
        ];

        return view('benchmark', compact('benchmarks'));
    }

    /**
     * Display analytics dashboard demonstrating database view usage
     */
    public function analytics()
    {
        // Example queries using the database view
        $vipAccounts = UserAccountSummary::vip()->get();
        $premiumAccounts = UserAccountSummary::premium()->get();
        $topTransactors = UserAccountSummary::topTransactors(5)->get();
        $activeAccounts = UserAccountSummary::active()->count();

        // Example queries using generated columns in transaction_logs
        $largeTransactions = TransactionLog::largeTransactions()
            ->completed()
            ->with(['fromUser', 'toUser'])
            ->orderByDesc('amount')
            ->limit(10)
            ->get();

        // Calculate total fees collected (using generated column)
        $totalFeesCollected = TransactionLog::completed()->sum('transaction_fee');

        return view('analytics', compact(
            'vipAccounts',
            'premiumAccounts',
            'topTransactors',
            'activeAccounts',
            'largeTransactions',
            'totalFeesCollected'
        ));
    }
}
