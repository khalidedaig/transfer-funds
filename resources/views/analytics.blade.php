@extends('layouts.app')

@section('title', 'Analytics - Lock Bank')

@section('breadcrumbs')
    <x-breadcrumb :items="[['label' => 'Analytics']]" />
@endsection

@section('content')
<div>
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Analytics Dashboard</h1>
        <p class="mt-2 text-gray-600">Advanced insights using SQL generated columns and database views</p>
    </div>

        <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-yellow-700">
                        This dashboard demonstrates <strong>SQL Generated Columns</strong> and <strong>Database Views</strong>.
                        All calculations are performed by the database, not PHP!
                    </p>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="text-gray-500 text-sm font-semibold mb-2">Active Accounts</div>
                <div class="text-3xl font-bold text-gray-800">{{ $activeAccounts }}</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="text-gray-500 text-sm font-semibold mb-2">VIP Accounts</div>
                <div class="text-3xl font-bold text-purple-600">{{ $vipAccounts->count() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="text-gray-500 text-sm font-semibold mb-2">Premium Accounts</div>
                <div class="text-3xl font-bold text-blue-600">{{ $premiumAccounts->count() }}</div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="text-gray-500 text-sm font-semibold mb-2">Total Fees Collected</div>
                <div class="text-3xl font-bold text-green-600">${{ number_format($totalFeesCollected, 2) }}</div>
                <div class="text-xs text-gray-500 mt-1">Calculated via generated column</div>
            </div>
        </div>

        <!-- Top Transactors (Database View) -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/>
                </svg>
                Top 5 Transactors
                <span class="ml-2 text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">Database View</span>
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account Tier</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Current Balance</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Volume</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Transactions</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Fees Paid</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($topTransactors as $account)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $account->name }}</div>
                                <div class="text-xs text-gray-500">{{ $account->email }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <x-badge :type="strtolower($account->account_tier)">
                                    {{ $account->account_tier }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm text-gray-900">${{ number_format($account->current_balance, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-semibold text-gray-900">${{ number_format($account->total_transaction_volume, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm text-gray-900">{{ $account->total_transactions }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm text-red-600">${{ number_format($account->total_fees_paid, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">No data available yet. Make some transfers first!</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Large Transactions (Generated Columns) -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"/>
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z" clip-rule="evenodd"/>
                </svg>
                Top 10 Large Transactions
                <span class="ml-2 text-xs bg-green-100 text-green-800 px-2 py-1 rounded">Generated Columns</span>
            </h2>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">From</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">To</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Fee (2%)</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Net Amount</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($largeTransactions as $transaction)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ $transaction->fromUser->name }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ $transaction->toUser->name }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-semibold text-gray-900">${{ number_format($transaction->amount, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm text-red-600">${{ number_format($transaction->transaction_fee, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-right text-sm text-green-600">${{ number_format($transaction->net_amount, 2) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <x-badge :type="$transaction->status">
                                    {{ ucfirst($transaction->status) }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $transaction->created_at->format('M d, Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">No large transactions yet. Try transferring $100 or more!</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    <!-- Technical Details -->
    <div class="mt-8 bg-blue-50 rounded-lg p-6">
        <h3 class="text-lg font-bold text-gray-800 mb-3">How This Works</h3>
        <div class="space-y-2 text-sm text-gray-700">
            <p><strong>Generated Columns:</strong> The transaction_logs table has several generated columns (transaction_fee, net_amount, is_large_transaction, etc.) that are automatically calculated by the database. You can query and filter by these columns directly!</p>
            <p><strong>Database View:</strong> The user_account_summary is a database view that aggregates transaction data for each user. It calculates totals, counts, and assigns account tiers automatically. Views are queryable like normal tables but always return fresh data.</p>
            <p><strong>Performance Benefits:</strong> All calculations happen at the database level, making queries faster and enabling proper indexing and sorting.</p>
        </div>
    </div>
</div>
@endsection
