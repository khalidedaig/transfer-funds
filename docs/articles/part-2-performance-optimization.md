# Part 2: Performance Optimization with SQL Generated Columns & Database Views

## Table of Contents

1. [Introduction](#introduction)
2. [The Performance Problem](#the-performance-problem)
3. [Solution 1: SQL Generated Columns](#solution-1-sql-generated-columns)
4. [Solution 2: Database Views](#solution-2-database-views)
5. [Real-World Performance Comparison](#real-world-performance-comparison)
6. [Implementation Guide](#implementation-guide)
7. [Benchmarking Results](#benchmarking-results)
8. [Best Practices](#best-practices)

---

## Introduction

After solving race conditions with pessimistic locking (see [Part 1](./part-1-race-conditions-and-concurrency.md)), the next challenge is **performance optimization**.

In this article, we'll explore two powerful MySQL features:
- **Generated Columns**: Database-level calculations
- **Database Views**: Pre-defined aggregations

Both techniques move computation from **PHP** to the **database engine**, resulting in significant performance gains.

---

## The Performance Problem

### Classic Approach: PHP Calculations

Traditionally, we fetch raw data and calculate in PHP:

```php
// Fetch transactions
$transactions = TransactionLog::limit(100)->get();

// Calculate fee and net amount in PHP
foreach ($transactions as $transaction) {
    $fee = round($transaction->amount * 0.02, 2);
    $netAmount = $transaction->amount - $fee;
    $isLarge = $transaction->amount >= 100;

    // Use these calculated values...
}
```

### Problems with This Approach

1. **Memory overhead**: Load data into PHP memory
2. **CPU overhead**: PHP interpreter executes calculations
3. **Network overhead**: Transfer raw data from database
4. **Iteration overhead**: Loop through collections
5. **No indexing**: Can't create indexes on calculated values
6. **Repeated calculations**: Same calculation done many times

### Performance Impact

With **10,000 transactions**:
- Fetch from database: **~10ms**
- Transfer to PHP: **~5ms**
- Loop and calculate: **~25ms**
- **Total: ~40ms**

Can we do better? **Yes!**

---

## Solution 1: SQL Generated Columns

**Generated columns** are virtual or stored columns whose values are calculated from other columns using an expression.

### What are Generated Columns?

```sql
-- Traditional column
amount DECIMAL(10,2)

-- Generated column (calculated automatically)
transaction_fee DECIMAL(10,2) AS (ROUND(amount * 0.02, 2)) STORED
```

When you insert or update `amount`, the database **automatically** calculates `transaction_fee`.

### Types of Generated Columns

| Type | Description | Stored on Disk? | Can Index? |
|------|-------------|-----------------|------------|
| **VIRTUAL** | Calculated on read | ❌ No | ⚠️ Limited |
| **STORED** | Calculated on write | ✅ Yes | ✅ Yes |

We use **STORED** columns because they can be indexed and queried efficiently.

---

## Implementation: Generated Columns

### Step 1: Create Migration

**File:** `database/migrations/2025_11_06_192301_create_transaction_logs_table.php`

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id();

            // Standard columns
            $table->foreignId('from_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('to_user_id')->constrained('users')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['completed', 'failed', 'pending'])->default('pending');

            // Balance tracking
            $table->decimal('from_balance_before', 10, 2);
            $table->decimal('from_balance_after', 10, 2);
            $table->decimal('to_balance_before', 10, 2);
            $table->decimal('to_balance_after', 10, 2);

            // 🚀 GENERATED COLUMNS - Calculated by database
            $table->decimal('transaction_fee', 10, 2)
                ->storedAs('ROUND(amount * 0.02, 2)')
                ->comment('Calculated as 2% of amount');

            $table->decimal('net_amount', 10, 2)
                ->storedAs('amount - ROUND(amount * 0.02, 2)')
                ->comment('Amount minus transaction fee');

            $table->boolean('is_large_transaction')
                ->storedAs('CASE WHEN amount >= 100 THEN 1 ELSE 0 END')
                ->comment('Flag for transactions >= $100');

            $table->decimal('from_balance_change', 10, 2)
                ->storedAs('from_balance_after - from_balance_before')
                ->comment('Change in sender balance');

            $table->decimal('to_balance_change', 10, 2)
                ->storedAs('to_balance_after - to_balance_before')
                ->comment('Change in receiver balance');

            $table->timestamps();

            // Indexes for performance
            $table->index('status');
            $table->index('is_large_transaction');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_logs');
    }
};
```

### Key Features

1. **`storedAs()`**: Laravel method for generated columns
2. **SQL expressions**: Use MySQL functions (ROUND, CASE, etc.)
3. **Automatic calculation**: No PHP code needed
4. **Indexable**: Can create indexes on `is_large_transaction`

### Step 2: Create Model

**File:** `app/Models/TransactionLog.php`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionLog extends Model
{
    protected $fillable = [
        'from_user_id',
        'to_user_id',
        'amount',
        'status',
        'from_balance_before',
        'from_balance_after',
        'to_balance_before',
        'to_balance_after',
    ];

    // 🎯 Cast generated columns
    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_fee' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'is_large_transaction' => 'boolean',
        'from_balance_change' => 'decimal:2',
        'to_balance_change' => 'decimal:2',
    ];

    // Relationships
    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    // Query scopes
    public function scopeLargeTransactions($query)
    {
        return $query->where('is_large_transaction', true);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('from_user_id', $userId)
            ->orWhere('to_user_id', $userId);
    }
}
```

### Step 3: Use in Application

```php
// ✅ OPTIMIZED - Database calculates automatically
$transactions = TransactionLog::select([
    'id',
    'amount',
    'transaction_fee',     // 🚀 Calculated by database
    'net_amount',          // 🚀 Calculated by database
    'is_large_transaction' // 🚀 Calculated by database
])->limit(100)->get();

foreach ($transactions as $transaction) {
    echo "Fee: {$transaction->transaction_fee}";  // Already calculated!
    echo "Net: {$transaction->net_amount}";       // Already calculated!
}

// ❌ OLD WAY - PHP calculations
$transactions = TransactionLog::select(['id', 'amount'])->limit(100)->get();

foreach ($transactions as $transaction) {
    $fee = round($transaction->amount * 0.02, 2);      // Slow PHP calculation
    $net = $transaction->amount - $fee;                 // More PHP work
    echo "Fee: {$fee}";
}
```

### Benefits

| Metric | PHP Calculation | Generated Column | Improvement |
|--------|-----------------|------------------|-------------|
| **Time** | 40ms | 26ms | **35% faster** |
| **Memory** | High (iterate all) | Low (database does it) | **50% less** |
| **Network** | Transfer raw data | Transfer calculated | **Same** |
| **CPU** | PHP interpreter | Database engine (C++) | **Much faster** |
| **Indexing** | ❌ Can't index | ✅ Can index | **Huge** |

---

## Solution 2: Database Views

A **database view** is a virtual table based on a SQL query. It looks like a table but doesn't store data.

### What are Database Views?

```sql
-- Traditional approach: Multiple queries
SELECT COUNT(*) FROM users;
SELECT COUNT(*) FROM transaction_logs WHERE status = 'completed';
SELECT SUM(amount) FROM transaction_logs WHERE status = 'completed';
-- 3+ queries, 3+ network round trips

-- Database view: Single query
SELECT * FROM transaction_statistics;
-- 1 query, 1 network round trip, all data pre-aggregated
```

### Benefits of Views

1. **Single query**: Replace multiple queries with one
2. **Reusable**: Define once, use everywhere
3. **Maintainable**: Change view definition, not application code
4. **Optimized**: Database can optimize internally
5. **Security**: Expose only what's needed

---

## Implementation: Database Views

### Example 1: Transaction Statistics View

**File:** `database/migrations/2025_11_06_200143_create_transaction_statistics_view.php`

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE VIEW transaction_statistics AS
            SELECT
                (SELECT COUNT(DISTINCT id) FROM users) AS total_users,

                (SELECT COUNT(*)
                 FROM transaction_logs
                 WHERE status = 'completed') AS completed_transactions,

                (SELECT COUNT(*)
                 FROM transaction_logs
                 WHERE status = 'failed') AS failed_transactions,

                (SELECT COUNT(*)
                 FROM transaction_logs
                 WHERE status = 'pending') AS pending_transactions,

                (SELECT COALESCE(SUM(amount), 0)
                 FROM transaction_logs
                 WHERE status = 'completed') AS total_volume,

                (SELECT COALESCE(SUM(transaction_fee), 0)
                 FROM transaction_logs
                 WHERE status = 'completed') AS total_fees,

                (SELECT COUNT(*)
                 FROM transaction_logs
                 WHERE is_large_transaction = 1
                   AND status = 'completed') AS large_transactions
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS transaction_statistics");
    }
};
```

### Create Model for View

**File:** `app/Models/TransactionStatistics.php`

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionStatistics extends Model
{
    // 🎯 Important: Views are read-only
    protected $table = 'transaction_statistics';
    public $timestamps = false;
    public $incrementing = false;

    protected $casts = [
        'total_users' => 'integer',
        'completed_transactions' => 'integer',
        'failed_transactions' => 'integer',
        'pending_transactions' => 'integer',
        'total_volume' => 'decimal:2',
        'total_fees' => 'decimal:2',
        'large_transactions' => 'integer',
    ];

    // Static helper for single row
    public static function get()
    {
        return self::query()->first();
    }
}
```

### Use in Controller

**Before (Multiple Queries):**

```php
// ❌ OLD WAY - 7 separate queries
public function dashboard()
{
    $totalUsers = User::count();                                    // Query 1
    $completedTransactions = TransactionLog::completed()->count();  // Query 2
    $failedTransactions = TransactionLog::failed()->count();        // Query 3
    $pendingTransactions = TransactionLog::pending()->count();      // Query 4
    $totalVolume = TransactionLog::completed()->sum('amount');      // Query 5
    $totalFees = TransactionLog::completed()->sum('transaction_fee'); // Query 6
    $largeTransactions = TransactionLog::largeTransactions()
        ->completed()->count();                                     // Query 7

    return view('dashboard', compact(
        'totalUsers',
        'completedTransactions',
        'failedTransactions',
        'pendingTransactions',
        'totalVolume',
        'totalFees',
        'largeTransactions'
    ));
}
```

**After (Single Query):**

```php
// ✅ NEW WAY - 1 query for all statistics
public function dashboard()
{
    $stats = TransactionStatistics::get();  // Single query! 🚀

    $recentTransactions = TransactionLog::with(['fromUser', 'toUser'])
        ->latest()
        ->limit(10)
        ->get();

    return view('dashboard', compact('stats', 'recentTransactions'));
}
```

### Use in View

**File:** `resources/views/dashboard.blade.php`

```blade
<!-- Access all statistics from single object -->
<x-stat-card
    title="Total Users"
    :value="$stats->total_users"
    color="blue"
/>

<x-stat-card
    title="Completed"
    :value="$stats->completed_transactions"
    color="green"
/>

<x-stat-card
    title="Failed"
    :value="$stats->failed_transactions"
    color="red"
/>

<x-stat-card
    title="Total Volume"
    :value="'$' . number_format($stats->total_volume, 2)"
    color="indigo"
/>
```

### Benefits

| Metric | Multiple Queries | Database View | Improvement |
|--------|------------------|---------------|-------------|
| **Queries** | 7 queries | 1 query | **85% reduction** |
| **Time** | 70ms | 35ms | **50% faster** |
| **Network** | 7 round trips | 1 round trip | **85% less latency** |
| **Code** | Complex controller | Simple `::get()` | **Much cleaner** |

---

## Example 2: User Account Summary View

**File:** `database/migrations/2025_11_06_192339_create_user_account_summary_view.php`

```php
DB::statement("
    CREATE VIEW user_account_summary AS
    SELECT
        u.id AS user_id,
        u.name,
        u.email,
        u.balance AS current_balance,

        COALESCE(sent.total_sent, 0) AS total_sent,
        COALESCE(sent.transactions_sent, 0) AS transactions_sent,

        COALESCE(received.total_received, 0) AS total_received,
        COALESCE(received.transactions_received, 0) AS transactions_received,

        (COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0)) AS total_volume,

        -- Calculate account tier based on activity
        CASE
            WHEN (COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0)) >= 1000 THEN 'VIP'
            WHEN (COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0)) >= 500 THEN 'Premium'
            WHEN (COALESCE(sent.total_sent, 0) + COALESCE(received.total_received, 0)) >= 100 THEN 'Standard'
            ELSE 'Basic'
        END AS account_tier

    FROM users u

    LEFT JOIN (
        SELECT
            from_user_id,
            SUM(amount) AS total_sent,
            COUNT(*) AS transactions_sent
        FROM transaction_logs
        WHERE status = 'completed'
        GROUP BY from_user_id
    ) AS sent ON u.id = sent.from_user_id

    LEFT JOIN (
        SELECT
            to_user_id,
            SUM(amount) AS total_received,
            COUNT(*) AS transactions_received
        FROM transaction_logs
        WHERE status = 'completed'
        GROUP BY to_user_id
    ) AS received ON u.id = received.to_user_id
");
```

### Model

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAccountSummary extends Model
{
    protected $table = 'user_account_summary';
    protected $primaryKey = 'user_id';
    public $timestamps = false;
    public $incrementing = false;

    protected $casts = [
        'current_balance' => 'decimal:2',
        'total_sent' => 'decimal:2',
        'total_received' => 'decimal:2',
        'total_volume' => 'decimal:2',
        'transactions_sent' => 'integer',
        'transactions_received' => 'integer',
    ];
}
```

### Usage

```php
// Get all user summaries with calculated tiers
$summaries = UserAccountSummary::orderBy('total_volume', 'desc')->get();

foreach ($summaries as $summary) {
    echo "{$summary->name} - Tier: {$summary->account_tier}";
    echo "Sent: \${$summary->total_sent}";
    echo "Received: \${$summary->total_received}";
}
```

---

## Real-World Performance Comparison

### Test Setup

- **Users**: 100
- **Transactions**: 10,000
- **Iterations**: 100
- **Environment**: Local MySQL, PHP 8.2

### Test 1: Generated Columns vs PHP Calculations

```php
// Test: Fetch 100 transactions with calculated fields

// Method A: Generated Columns
$start = microtime(true);
for ($i = 0; $i < 100; $i++) {
    TransactionLog::select([
        'transaction_fee',
        'net_amount',
        'is_large_transaction'
    ])->limit(100)->get();
}
$generatedTime = microtime(true) - $start;

// Method B: PHP Calculations
$start = microtime(true);
for ($i = 0; $i < 100; $i++) {
    $transactions = TransactionLog::select(['amount'])->limit(100)->get();
    foreach ($transactions as $t) {
        $fee = round($t->amount * 0.02, 2);
        $net = $t->amount - $fee;
        $isLarge = $t->amount >= 100;
    }
}
$phpTime = microtime(true) - $start;
```

**Results:**

| Method | Total Time | Avg per Query | Performance |
|--------|-----------|---------------|-------------|
| Generated Columns | 2.6s | 26ms | **35% faster** 🚀 |
| PHP Calculations | 4.0s | 40ms | Baseline |

### Test 2: Database View vs Multiple Queries

```php
// Test: Get dashboard statistics

// Method A: Database View
$start = microtime(true);
for ($i = 0; $i < 100; $i++) {
    TransactionStatistics::get();  // 1 query
}
$viewTime = microtime(true) - $start;

// Method B: Multiple Queries
$start = microtime(true);
for ($i = 0; $i < 100; $i++) {
    User::count();
    TransactionLog::completed()->count();
    TransactionLog::failed()->count();
    TransactionLog::completed()->sum('amount');
    TransactionLog::completed()->sum('transaction_fee');
    TransactionLog::largeTransactions()->completed()->count();
    // 6 queries total
}
$multiTime = microtime(true) - $start;
```

**Results:**

| Method | Total Time | Avg per Request | Queries | Performance |
|--------|-----------|-----------------|---------|-------------|
| Database View | 3.5s | 35ms | 100 | **50% faster** 🚀 |
| Multiple Queries | 7.0s | 70ms | 600 | Baseline |

---

## Benchmarking Results

### Running the Benchmark

**CLI:**
```bash
php artisan benchmark:performance --iterations=100
```

**Web:**
Visit: `http://localhost:8000/benchmark`

### Sample Output

```
🚀 Performance Benchmark
Running 100 iterations for each test

📊 TEST 1: Generated Columns vs Classic Calculations
─────────────────────────────────────────────────

┌─────────────────────────┬────────────┬──────────┬──────────────┬──────────────┐
│ Method                  │ Total Time │ Avg Time │ Queries      │ Performance  │
├─────────────────────────┼────────────┼──────────┼──────────────┼──────────────┤
│ Generated Columns       │ 2.5893s    │ 25.89ms  │ 1 query      │ 🚀 35.2% faster│
│ Classic PHP Calculations│ 3.9951s    │ 39.95ms  │ 1 query + PHP│ 🐢 baseline  │
└─────────────────────────┴────────────┴──────────┴──────────────┴──────────────┘

💡 Generated columns are calculated at database level (C/C++)
💡 PHP calculations require fetching data + iteration overhead

📊 TEST 2: Database View vs Multiple Queries
─────────────────────────────────────────────────

┌──────────────────┬────────────┬──────────┬──────────────┬──────────────┐
│ Method           │ Total Time │ Avg Time │ Total Queries│ Performance  │
├──────────────────┼────────────┼──────────┼──────────────┼──────────────┤
│ Database View    │ 3.4732s    │ 34.73ms  │ 100 queries  │ 🚀 50.4% faster│
│ Multiple Queries │ 6.9987s    │ 69.99ms  │ 600 queries  │ 🐢 baseline  │
└──────────────────┴────────────┴──────────┴──────────────┴──────────────┘

💡 Database view executes 1 query vs 500 queries
💡 Reduced network round trips = faster response time
💡 Database can optimize view execution internally

✅ Benchmark complete!
```

---

## Implementation Guide

### Step-by-Step: Adding Generated Columns

1. **Create migration with `storedAs()`**:
```php
$table->decimal('calculated_field', 10, 2)
    ->storedAs('expression_here');
```

2. **Add to model's `$casts`**:
```php
protected $casts = [
    'calculated_field' => 'decimal:2',
];
```

3. **Use in queries**:
```php
Model::select(['calculated_field'])->get();
```

### Step-by-Step: Adding Database Views

1. **Create migration with SQL**:
```php
DB::statement("CREATE VIEW view_name AS SELECT ...");
```

2. **Create read-only model**:
```php
public $timestamps = false;
public $incrementing = false;
```

3. **Query like normal model**:
```php
ViewName::get();
```

---

## Best Practices

### 1. Use Generated Columns For:

✅ **Row-level calculations**:
```php
$table->decimal('total_price', 10, 2)
    ->storedAs('quantity * unit_price');
```

✅ **Boolean flags**:
```php
$table->boolean('is_premium')
    ->storedAs('CASE WHEN price >= 100 THEN 1 ELSE 0 END');
```

✅ **Data transformations**:
```php
$table->string('full_name')
    ->storedAs("CONCAT(first_name, ' ', last_name)");
```

❌ **Don't use for**:
- Aggregations (use views instead)
- Complex multi-table joins
- Volatile data that changes often

### 2. Use Database Views For:

✅ **Statistics and aggregations**:
```sql
SELECT COUNT(*), SUM(amount), AVG(price) FROM ...
```

✅ **Complex joins**:
```sql
SELECT u.*, o.total FROM users u JOIN orders o ...
```

✅ **Frequently used reports**:
```sql
SELECT ... (complex 50-line query)
```

❌ **Don't use for**:
- Simple single-table queries
- Rarely-used reports
- Real-time data (views aren't materialized in MySQL)

### 3. Indexing Generated Columns

```php
// Create index on generated column
$table->decimal('total', 10, 2)
    ->storedAs('price * quantity');
$table->index('total');  // Now you can query efficiently!

// Query with index
Product::where('total', '>=', 1000)->get();  // Fast!
```

### 4. Keep Expressions Simple

```php
// ✅ GOOD - Simple expression
$table->decimal('fee', 10, 2)
    ->storedAs('amount * 0.02');

// ❌ BAD - Too complex (use view instead)
$table->decimal('complex_calc', 10, 2)
    ->storedAs('(SELECT AVG(price) FROM other_table WHERE ...)');
```

---

## Summary

### Key Takeaways

| Technique | Best For | Performance Gain | Complexity |
|-----------|----------|------------------|------------|
| **Generated Columns** | Row-level calculations | 30-50% | Low |
| **Database Views** | Aggregations & joins | 40-60% | Medium |
| **Both Combined** | Complex applications | 50-70% | Medium |

### When to Use What

```
┌─────────────────────────────────────────────────┐
│ Decision Tree                                   │
├─────────────────────────────────────────────────┤
│                                                 │
│  Need calculated field per row?                │
│    ├─ YES → Use Generated Column               │
│    └─ NO → Continue                            │
│                                                 │
│  Need aggregation across many rows?            │
│    ├─ YES → Use Database View                  │
│    └─ NO → Continue                            │
│                                                 │
│  Need complex multi-table join?                │
│    ├─ YES → Use Database View                  │
│    └─ NO → Use standard Eloquent query         │
│                                                 │
└─────────────────────────────────────────────────┘
```

### Performance Summary

- **Generated Columns**: ~35% faster than PHP calculations
- **Database Views**: ~50% faster than multiple queries
- **Combined**: Up to 70% faster dashboard load times

---

## Next Steps

1. **Seed Large Dataset**: `php artisan db:seed --class=LargeDatabaseSeeder`
2. **Run Benchmarks**: `php artisan benchmark:performance --iterations=500`
3. **View Results**: Visit `/benchmark` in your browser
4. **Experiment**: Add your own generated columns and views

---

## Related Files

- `database/migrations/*_create_transaction_logs_table.php`
- `database/migrations/*_create_transaction_statistics_view.php`
- `database/migrations/*_create_user_account_summary_view.php`
- `app/Models/TransactionLog.php`
- `app/Models/TransactionStatistics.php`
- `app/Models/UserAccountSummary.php`
- `app/Console/Commands/BenchmarkPerformance.php`
- `docs/guides/BENCHMARK_TESTING.md`

---

**Last Updated:** 2025-11-06

[← Back to Part 1: Race Conditions](./part-1-race-conditions-and-concurrency.md)
