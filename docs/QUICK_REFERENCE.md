# Quick Reference Guide

## 🚀 Commands

### Setup
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

### Seeding Data
```bash
# Small dataset (3 users)
php artisan migrate:fresh --seed

# Large dataset (100 users, 10K transactions)
php artisan migrate:fresh --seed --seeder=LargeDatabaseSeeder
```

### Benchmarking
```bash
# Default (100 iterations)
php artisan benchmark:performance

# Custom iterations
php artisan benchmark:performance --iterations=500

# Web interface
open http://localhost:8000/benchmark
```

### Development
```bash
# Start all services concurrently
composer dev

# Or individually
php artisan serve              # Server
php artisan queue:listen       # Queue worker
php artisan pail              # Logs
npm run dev                   # Vite
```

---

## 📂 File Locations

### Controllers
- `app/Http/Controllers/BankController.php` - Main controller

### Services
- `app/Services/BankService.php` - Transfer logic with locking

### Models
- `app/Models/User.php` - User with balance
- `app/Models/TransactionLog.php` - With generated columns
- `app/Models/TransactionStatistics.php` - View model (stats)
- `app/Models/UserAccountSummary.php` - View model (summaries)

### Migrations
- `database/migrations/*_create_transaction_logs_table.php`
- `database/migrations/*_create_transaction_statistics_view.php`
- `database/migrations/*_create_user_account_summary_view.php`

### Views
- `resources/views/layouts/app.blade.php` - Master layout
- `resources/views/dashboard.blade.php` - Dashboard
- `resources/views/transfer.blade.php` - Transfer form
- `resources/views/analytics.blade.php` - Analytics
- `resources/views/benchmark.blade.php` - Benchmarks

### Components
- `resources/views/components/badge.blade.php`
- `resources/views/components/stat-card.blade.php`
- `resources/views/components/alert.blade.php`
- `resources/views/components/input.blade.php`
- `resources/views/components/breadcrumb.blade.php`

---

## 🔒 Pessimistic Locking Pattern

```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () use ($userId, $amount) {
    // Lock the row
    $user = User::where('id', $userId)
        ->lockForUpdate()
        ->first();

    // Check balance
    if ($user->balance < $amount) {
        return false;
    }

    // Modify safely
    $user->balance -= $amount;
    $user->save();

    return true;
});
```

**Key points:**
- Always wrap in `DB::transaction()`
- Use `lockForUpdate()` before reading
- Lock all affected rows
- Keep transactions short

---

## 🚀 Generated Columns Pattern

### Migration
```php
$table->decimal('calculated_field', 10, 2)
    ->storedAs('expression')
    ->comment('Description');

// Examples
$table->decimal('fee', 10, 2)
    ->storedAs('amount * 0.02');

$table->boolean('is_large')
    ->storedAs('CASE WHEN amount >= 100 THEN 1 ELSE 0 END');
```

### Model
```php
protected $casts = [
    'calculated_field' => 'decimal:2',
];

// DON'T add to $fillable - generated columns are read-only
```

### Usage
```php
// Automatic calculation
$record = Model::select(['calculated_field'])->first();
echo $record->calculated_field;  // Already calculated!

// Filtering
Model::where('is_large', true)->get();

// Indexing
$table->index('calculated_field');
```

---

## 📊 Database Views Pattern

### Migration
```php
use Illuminate\Support\Facades\DB;

public function up(): void
{
    DB::statement("
        CREATE VIEW view_name AS
        SELECT
            column1,
            COUNT(*) as count,
            SUM(amount) as total
        FROM table_name
        GROUP BY column1
    ");
}

public function down(): void
{
    DB::statement("DROP VIEW IF EXISTS view_name");
}
```

### Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewName extends Model
{
    protected $table = 'view_name';
    public $timestamps = false;
    public $incrementing = false;

    protected $casts = [
        'count' => 'integer',
        'total' => 'decimal:2',
    ];
}
```

### Usage
```php
// Query like any model
$results = ViewName::get();
$filtered = ViewName::where('total', '>', 1000)->get();

// Static helper
public static function getSingle()
{
    return self::query()->first();
}
```

---

## 🧪 Testing Concurrent Operations

```php
use Illuminate\Support\Facades\Concurrency;

// Run functions in parallel
$results = Concurrency::run([
    fn() => $service->transfer($from, $to1, $amount),
    fn() => $service->transfer($from, $to2, $amount),
]);

// Check results
$successCount = count(array_filter($results));
```

---

## 📈 Performance Benchmarking Pattern

```php
// Start timer
$start = microtime(true);

// Run test multiple times
for ($i = 0; $i < $iterations; $i++) {
    // Your code here
}

// Calculate results
$elapsed = microtime(true) - $start;
$average = $elapsed / $iterations;

// Display
echo "Total: " . number_format($elapsed, 4) . "s\n";
echo "Avg: " . number_format($average * 1000, 2) . "ms\n";
```

---

## 🎨 Blade Components Usage

### Badge
```blade
<x-badge type="completed">Completed</x-badge>
<x-badge type="failed">Failed</x-badge>
<x-badge type="vip">VIP</x-badge>
```

### Stat Card
```blade
<x-stat-card
    title="Total Users"
    :value="$count"
    color="blue"
    :icon="'<svg>...</svg>'"
/>
```

### Alert
```blade
<x-alert type="success" message="Transfer successful!" />
<x-alert type="error" message="Transfer failed!" />
```

### Input
```blade
<x-input
    type="number"
    name="amount"
    label="Amount"
    :required="true"
/>
```

### Breadcrumb
```blade
<x-breadcrumb :items="[
    ['label' => 'Dashboard', 'url' => route('dashboard')],
    ['label' => 'Transfer'],
]" />
```

---

## 🔢 Database Statistics

### Transaction Statistics View
```php
$stats = TransactionStatistics::get();

echo $stats->total_users;              // Total users count
echo $stats->completed_transactions;   // Completed count
echo $stats->failed_transactions;      // Failed count
echo $stats->total_volume;             // Total amount
echo $stats->total_fees;               // Total fees
echo $stats->large_transactions;       // Large transaction count
```

### User Account Summary View
```php
$summaries = UserAccountSummary::all();

foreach ($summaries as $summary) {
    echo $summary->name;                    // User name
    echo $summary->current_balance;         // Current balance
    echo $summary->total_sent;              // Total sent
    echo $summary->total_received;          // Total received
    echo $summary->account_tier;            // VIP/Premium/Standard/Basic
}
```

---

## 🎯 Routes

| URL | Method | Description |
|-----|--------|-------------|
| `/` | GET | Dashboard |
| `/transfer` | GET | Transfer form |
| `/transfer` | POST | Process transfer |
| `/analytics` | GET | User analytics |
| `/benchmark` | GET | Performance benchmarks |

---

## 🔍 Common Queries

### Get completed transactions
```php
TransactionLog::completed()->get();
```

### Get large transactions
```php
TransactionLog::largeTransactions()->get();
```

### Get user transactions
```php
TransactionLog::forUser($userId)->get();
```

### Get recent transactions with users
```php
TransactionLog::with(['fromUser', 'toUser'])
    ->latest()
    ->limit(10)
    ->get();
```

---

## ⚠️ Common Pitfalls

### ❌ DON'T: Check outside transaction
```php
if ($user->balance >= $amount) {
    DB::transaction(function () {
        // Race condition!
    });
}
```

### ✅ DO: Check inside with lock
```php
DB::transaction(function () {
    $user = User::lockForUpdate()->find($id);
    if ($user->balance >= $amount) {
        // Safe
    }
});
```

### ❌ DON'T: Forget to lock all rows
```php
DB::transaction(function () {
    $from = User::lockForUpdate()->find($fromId);
    $to = User::find($toId);  // Not locked!
});
```

### ✅ DO: Lock all affected rows
```php
DB::transaction(function () {
    $from = User::lockForUpdate()->find($fromId);
    $to = User::lockForUpdate()->find($toId);
});
```

### ❌ DON'T: Add generated columns to fillable
```php
protected $fillable = [
    'amount',
    'transaction_fee',  // ❌ This is generated!
];
```

### ✅ DO: Only add to casts
```php
protected $fillable = [
    'amount',
];

protected $casts = [
    'transaction_fee' => 'decimal:2',
];
```

---

## 📊 Performance Expectations

### Generated Columns vs PHP
- **Small dataset (100 records)**: 20-30% faster
- **Medium dataset (1K records)**: 30-40% faster
- **Large dataset (10K records)**: 35-50% faster

### Database Views vs Multiple Queries
- **Simple views (2-3 queries)**: 30-40% faster
- **Medium views (4-6 queries)**: 40-50% faster
- **Complex views (6+ queries)**: 50-65% faster

---

## 🛠️ Troubleshooting

### Seeder too slow?
```bash
# Reduce transaction count
# Edit: database/seeders/LargeDatabaseSeeder.php
# Change: $totalTransactions = 10000;
# To:     $totalTransactions = 5000;
```

### Out of memory?
```bash
php -d memory_limit=512M artisan db:seed --class=LargeDatabaseSeeder
```

### Benchmarks inconsistent?
```bash
# Close other apps
# Run more iterations
php artisan benchmark:performance --iterations=1000

# Use large dataset
php artisan migrate:fresh --seed --seeder=LargeDatabaseSeeder
```

---

## 📚 Further Reading

- [Part 1: Race Conditions & Concurrency](./articles/part-1-race-conditions-and-concurrency.md)
- [Part 2: Performance Optimization](./articles/part-2-performance-optimization.md)
- [Benchmark Testing Guide](./guides/BENCHMARK_TESTING.md)
- [Main Documentation](./README.md)

---

**Last Updated:** 2025-11-06
