# SQL Generated Columns and Database Views Implementation

This document explains the implementation of SQL generated columns and database views in this Laravel application, based on the [Tighten article](https://tighten.com/insights/sql-generated-columns-and-views-how-to-use-them-in-your-laravel-app/).

## Overview

This implementation demonstrates two powerful database features:

1. **Generated Columns**: Database columns with values automatically calculated from other columns
2. **Database Views**: Saved SELECT queries that function as virtual tables

## What Was Added

### 1. Transaction Logs Table with Generated Columns

**Migration**: `database/migrations/2025_11_06_192301_create_transaction_logs_table.php`

This table tracks all fund transfers and includes several **generated columns**:

#### Regular Columns
- `from_user_id`, `to_user_id`: Foreign keys to users table
- `amount`: Transfer amount
- `from_balance_before`, `from_balance_after`: Sender's balance before/after transfer
- `to_balance_before`, `to_balance_after`: Receiver's balance before/after transfer
- `status`: Transaction status (pending, completed, failed)

#### Generated Columns (Calculated by Database)
- **`from_balance_change`**: `from_balance_after - from_balance_before`
  - Automatically calculates sender's balance change

- **`to_balance_change`**: `to_balance_after - to_balance_before`
  - Automatically calculates receiver's balance change

- **`transaction_fee`**: `ROUND(amount * 0.02, 2)`
  - Calculates 2% transaction fee

- **`net_amount`**: `amount - ROUND(amount * 0.02, 2)`
  - Calculates net amount after fee

- **`is_large_transaction`**: `CASE WHEN amount >= 100 THEN 1 ELSE 0 END`
  - Boolean flag for transactions >= $100

### 2. User Account Summary View

**Migration**: `database/migrations/2025_11_06_192339_create_user_account_summary_view.php`

This database view aggregates transaction data for each user:

#### View Columns
- `user_id`, `name`, `email`, `current_balance`: User information
- `total_sent`: Sum of all amounts sent
- `transactions_sent`: Count of transactions sent
- `total_received`: Sum of all amounts received
- `transactions_received`: Count of transactions received
- `total_transaction_volume`: Total of sent + received
- `total_transactions`: Total count of all transactions
- `total_fees_paid`: Sum of all transaction fees (uses generated column!)
- `large_transactions_sent`: Count of large transactions sent
- `large_transactions_received`: Count of large transactions received
- `last_transaction_at`: Most recent transaction date
- **`account_tier`**: Calculated tier based on transaction volume:
  - VIP: >= $1000
  - Premium: >= $500
  - Standard: >= $100
  - Basic: < $100

## Models

### TransactionLog Model

**File**: `app/Models/TransactionLog.php`

```php
// Key features:
- Fillable fields for manual data entry
- Cast generated columns to proper types (decimal, boolean)
- Relationships: fromUser(), toUser()
- Scopes: largeTransactions(), forUser(), completed()
```

**Usage Examples**:

```php
// Query large transactions (uses generated column directly!)
$largeTransactions = TransactionLog::largeTransactions()->get();

// Get transactions with fee data (generated column)
$totalFees = TransactionLog::sum('transaction_fee');

// Filter by generated column
$expensive = TransactionLog::where('is_large_transaction', true)->get();
```

### UserAccountSummary Model

**File**: `app/Models/UserAccountSummary.php`

```php
// Key features:
- Points to database view (not a table)
- Read-only (timestamps disabled)
- Scopes: vip(), premium(), active(), topTransactors()
```

**Usage Examples**:

```php
// Get VIP accounts
$vipUsers = UserAccountSummary::vip()->get();

// Get top transactors
$topUsers = UserAccountSummary::topTransactors(10)->get();

// Filter by any view column
$activeUsers = UserAccountSummary::where('total_transactions', '>', 0)->get();
```

## Updated Services

### BankService

**File**: `app/Services/BankService.php`

Updated to log all transactions (both successful and failed) to the `transaction_logs` table. When a record is created, the database automatically calculates all generated columns.

## Controllers and Routes

### BankController

**File**: `app/Http/Controllers/BankController.php`

Added two main features:

1. **index()** - Updated to show account summaries and recent transactions
2. **analytics()** - New method demonstrating advanced queries with generated columns and views

### Routes

**File**: `routes/web.php`

- `GET /` - Transfer form with data preview
- `POST /transfer-funds` - Process transfers
- `GET /analytics` - Analytics dashboard (NEW!)

## Views

### Analytics Dashboard

**File**: `resources/views/analytics.blade.php`

Demonstrates:
- Querying database views (account summaries, account tiers)
- Filtering by generated columns (large transactions)
- Aggregating generated columns (total fees)

## Key Benefits

### 1. Database-Level Calculations
All calculations happen in the database, not PHP. This is:
- **Faster**: Database engines are optimized for calculations
- **More reliable**: Consistent calculations every time
- **Memory efficient**: No need to load data into PHP to calculate

### 2. Queryable Computed Values

With generated columns, you can:

```php
// ✅ WORKS - Filter by generated column
TransactionLog::where('is_large_transaction', true)->get();

// ✅ WORKS - Sort by generated column
TransactionLog::orderBy('transaction_fee', 'desc')->get();

// ✅ WORKS - Aggregate generated column
TransactionLog::sum('transaction_fee');
```

Compare to Eloquent accessors (which DON'T work for queries):

```php
// ❌ DOESN'T WORK - Can't filter by accessor
Product::where('full_price', '>', 100)->get();
```

### 3. Reusable Complex Queries

Database views encapsulate complex queries:

```php
// Instead of writing this complex query every time:
$summary = DB::table('users')
    ->leftJoin(...)
    ->select(...)
    ->groupBy(...)
    ->get();

// Just query the view:
$summary = UserAccountSummary::all();
```

### 4. Universal Availability

Generated columns and views work with:
- Eloquent ORM
- Query Builder
- Raw SQL queries
- External applications accessing the same database

## Testing the Implementation

1. **Run migrations**:
   ```bash
   php artisan migrate
   ```

2. **Make some transfers**:
   - Visit http://localhost:8000
   - Transfer funds to beneficiaries
   - Try different amounts (< $100 and >= $100 to see large transaction flag)

3. **View analytics**:
   - Visit http://localhost:8000/analytics
   - See generated columns in action (fees, large transactions)
   - See database view data (account tiers, summaries)

4. **Query in Tinker**:
   ```bash
   php artisan tinker
   ```

   ```php
   // Check generated columns
   $tx = TransactionLog::first();
   $tx->transaction_fee; // Calculated by database
   $tx->is_large_transaction; // Calculated by database

   // Query by generated column
   TransactionLog::where('is_large_transaction', true)->count();

   // Use database view
   UserAccountSummary::vip()->get();
   ```

## When to Use Each Approach

### Use Generated Columns When:
- Need to filter/sort by computed values
- Calculations are based on other columns in the same table
- Want to index computed values for faster queries
- Need the value in multiple parts of your application

### Use Database Views When:
- Have complex queries repeated throughout your app
- Need to join multiple tables for reporting
- Want to provide simplified access to complex data
- Need read-only aggregated data

### Use Eloquent Accessors When:
- Logic requires PHP functions or packages
- Calculations depend on environment variables
- Working with small datasets
- Don't need to filter/sort by the computed value

## Performance Considerations

1. **Stored vs Virtual Generated Columns**:
   - This implementation uses `storedAs()` (stored generated columns)
   - Values are persisted to disk and updated when rows change
   - For read-heavy workloads, stored is better
   - For write-heavy workloads, virtual might be better

2. **View Performance**:
   - Views are re-calculated on every query
   - For frequently accessed data, consider materialized views (not supported in MySQL)
   - Add indexes on underlying tables for better view performance

3. **Indexing**:
   - Generated columns can be indexed (see migration)
   - Indexes on `is_large_transaction` speeds up filtering
   - Indexes on foreign keys help view joins

## Migration Best Practices

From the Tighten article:

1. **Always implement via migrations** - Keeps database changes in version control
2. **Include down() methods** - Ensure migrations are reversible
3. **Test both up and down** - Verify migrations work in both directions
4. **Document the logic** - Explain why calculations are done this way

## Further Reading

- [Original Tighten Article](https://tighten.com/insights/sql-generated-columns-and-views-how-to-use-them-in-your-laravel-app/)
- [MySQL Generated Columns](https://dev.mysql.com/doc/refman/8.0/en/create-table-generated-columns.html)
- [MySQL Views](https://dev.mysql.com/doc/refman/8.0/en/views.html)
- [Laravel Schema Builder](https://laravel.com/docs/11.x/migrations#columns)
