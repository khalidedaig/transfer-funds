# Lock Bank Application

A Laravel 12 banking application demonstrating advanced database optimization techniques and safe concurrent transaction handling.

## 🎯 What This Project Demonstrates

### 1. Race Condition Prevention 🔒
- Handling concurrent fund transfers safely
- Pessimistic database locking
- Transaction isolation and consistency
- **[Read Part 1: Race Conditions & Concurrency →](./docs/articles/part-1-race-conditions-and-concurrency.md)**

### 2. Performance Optimization 🚀
- SQL Generated Columns (database-level calculations)
- Database Views (aggregated statistics)
- 35-70% performance improvements
- **[Read Part 2: Performance Optimization →](./docs/articles/part-2-performance-optimization.md)**

## 📚 Documentation

**[📖 Full Documentation](./docs/README.md)** - Complete guide with examples

### Quick Links
- **[🔒 Part 1: Race Conditions](./docs/articles/part-1-race-conditions-and-concurrency.md)** - Concurrency control
- **[🚀 Part 2: Performance](./docs/articles/part-2-performance-optimization.md)** - Database optimization
- **[📊 Benchmark Guide](./docs/guides/BENCHMARK_TESTING.md)** - Testing & performance
- **[⚡ Quick Reference](./docs/QUICK_REFERENCE.md)** - Commands & patterns

## 🚀 Quick Start

### Installation

```bash
# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Setup database
php artisan migrate --seed

# Build assets
npm run build

# Start server
php artisan serve
```

Visit: `http://localhost:8000`

### Testing with Large Dataset

```bash
# Seed 100 users and 10,000 transactions
php artisan migrate:fresh --seed --seeder=LargeDatabaseSeeder

# Run performance benchmarks
php artisan benchmark:performance --iterations=100
```

## ✨ Key Features

### Concurrent Fund Transfers
Transfer money to multiple beneficiaries simultaneously with guaranteed consistency:
- Prevents double spending
- Maintains data integrity
- Logs all attempts (success & failure)

### SQL Generated Columns
Automatic calculations at database level:
- Transaction fees (2% of amount)
- Net amounts (amount minus fee)
- Transaction flags (is large, balance changes)
- **35% faster** than PHP calculations

### Database Views
Pre-aggregated statistics in a single query:
- Total users, transactions, volume
- Transaction counts by status
- Fee summaries
- **50% faster** than multiple queries

### Performance Benchmarking
Built-in tools to verify optimizations:
- CLI: `php artisan benchmark:performance`
- Web: `http://localhost:8000/benchmark`

## 🧪 Routes

| Route | Description |
|-------|-------------|
| `/` | Dashboard with statistics |
| `/transfer` | Transfer funds to beneficiaries |
| `/analytics` | User account summaries |
| `/benchmark` | Performance comparisons |

## 📂 Project Structure

```
lock-bank-app/
├── app/
│   ├── Console/Commands/
│   │   └── BenchmarkPerformance.php     # Benchmark command
│   ├── Http/Controllers/
│   │   └── BankController.php           # Main controller
│   ├── Models/
│   │   ├── TransactionLog.php           # With generated columns
│   │   ├── TransactionStatistics.php    # View model
│   │   └── UserAccountSummary.php       # View model
│   └── Services/
│       └── BankService.php              # Transfer logic
├── database/
│   ├── migrations/                      # Schema & views
│   └── seeders/
│       ├── DatabaseSeeder.php           # 3 users (default)
│       └── LargeDatabaseSeeder.php      # 100 users + 10K transactions
├── resources/views/
│   ├── components/                      # Reusable UI components
│   ├── dashboard.blade.php              # Statistics
│   ├── transfer.blade.php               # Transfer form
│   ├── analytics.blade.php              # User analytics
│   └── benchmark.blade.php              # Performance results
└── docs/
    ├── README.md                        # Full documentation
    ├── QUICK_REFERENCE.md               # Quick reference
    ├── articles/                        # In-depth articles
    └── guides/                          # Implementation guides
```

## 📊 Performance Results

With large dataset (100 users, 10,000 transactions):

| Optimization | Improvement | Why |
|--------------|-------------|-----|
| **Generated Columns** | 35-50% faster | Database calculates (C++) vs PHP |
| **Database Views** | 50-65% faster | 1 query vs 6 queries |
| **Combined** | ~60% faster | Both working together |

### Real-World Impact

**Dashboard Load Time:**
- Before: 7 queries, ~70ms
- After: 1 query, ~35ms
- **Improvement: 50% faster** ✅

## 🔑 Key Concepts

### Pessimistic Locking
```php
DB::transaction(function () {
    $user = User::lockForUpdate()->find($id);
    $user->balance -= $amount;
    $user->save();
});
```

### Generated Columns
```php
// Migration
$table->decimal('fee', 10, 2)
    ->storedAs('amount * 0.02');

// Usage - no calculation needed!
$transaction->fee;  // Already calculated
```

### Database Views
```php
// Single query for all stats
$stats = TransactionStatistics::get();
echo $stats->total_users;
echo $stats->completed_transactions;
echo $stats->total_volume;
```

## 🎓 Learning Path

1. **Beginner**: Run the app, explore features
2. **Intermediate**: Read [Part 1](./docs/articles/part-1-race-conditions-and-concurrency.md) & [Part 2](./docs/articles/part-2-performance-optimization.md)
3. **Advanced**: Study implementation, run benchmarks, apply to your projects

## 📖 Additional Resources

- [Laravel Documentation](https://laravel.com/docs)
- [MySQL Generated Columns](https://dev.mysql.com/doc/refman/8.0/en/create-table-generated-columns.html)
- [MySQL Views](https://dev.mysql.com/doc/refman/8.0/en/views.html)
- [Tighten Article (Original Inspiration)](https://tighten.com/insights/sql-generated-columns-and-views-how-to-use-them-in-your-laravel-app/)

## 🛠️ Development

### Commands
```bash
# Development server with all services
composer dev

# Build assets for production
npm run build

# Development with hot reload
npm run dev

# Run benchmarks
php artisan benchmark:performance

# Seed large dataset
php artisan db:seed --class=LargeDatabaseSeeder

# Run tests
php artisan test

# Code formatting
./vendor/bin/pint
```

### Environment Requirements
- PHP 8.2+
- MySQL 8.0+
- Composer
- Node.js & NPM

## 📝 License

Open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## 🌟 Why This Project?

This application serves as a **practical reference** for:
- Backend developers learning about race conditions
- Engineers optimizing database performance
- Teams implementing financial transactions
- Anyone interested in Laravel best practices

### What You'll Learn
✅ How to prevent race conditions with locking
✅ When to use generated columns vs PHP calculations
✅ When to use database views vs multiple queries
✅ How to benchmark and measure performance
✅ Best practices for financial transactions

---

**[📖 Read the Full Documentation →](./docs/README.md)**

**[⚡ Quick Reference Guide →](./docs/QUICK_REFERENCE.md)**

**Last Updated:** 2025-11-06
