# Transaction Logging System

## Overview

The application now logs ALL transaction attempts, including failed ones due to insufficient balance. This provides complete audit trails and transparency.

## Transaction Status Types

The `transaction_logs` table tracks three status types:

1. **completed** (green badge) - Successful transfers
2. **failed** (red badge) - Failed transfers (insufficient balance, errors)
3. **pending** (yellow badge) - Queued/processing transfers (future use)

## Where Transactions Are Logged

### 1. Controller Level (Pre-validation)

**File**: `app/Http/Controllers/BankController.php` (lines 67-87)

When the controller detects insufficient balance BEFORE attempting transfers:
- Creates failed transaction logs for ALL beneficiaries
- Shows error message to user
- Prevents unnecessary database operations

**Example Scenario**:
```
John (balance: $50) tries to send $100 to Alicia and Phillipe
Total required: $200
Result: 2 failed transaction logs created
```

### 2. Service Level (During Transfer)

**File**: `app/Services/BankService.php` (lines 19-32)

When individual transfers fail during concurrent processing:
- Creates failed transaction log for that specific transfer
- Returns false to indicate failure
- Continues with other transfers in the batch

**Example Scenario**:
```
John (balance: $150) sends $100 to Alicia and Phillipe concurrently
- Transfer to Alicia: Success ($100 deducted, balance now $50)
- Transfer to Phillipe: Failed (only $50 left, needs $100)
Result: 1 completed + 1 failed transaction log
```

## Benefits

### 1. Complete Audit Trail
Every transaction attempt is recorded, even failures:
- Track attempted fraudulent transfers
- Identify users repeatedly attempting transfers without funds
- Generate reports on failed transactions

### 2. User Transparency
Users can see their complete transaction history:
- Successful transfers (green)
- Failed attempts (red)
- Why transfers failed

### 3. Analytics
Query failed transactions for insights:
```php
// Get all failed transactions
$failed = TransactionLog::where('status', 'failed')->get();

// Users with most failed attempts
$problematicUsers = TransactionLog::where('status', 'failed')
    ->select('from_user_id', DB::raw('count(*) as failed_count'))
    ->groupBy('from_user_id')
    ->orderByDesc('failed_count')
    ->get();
```

### 4. Generated Columns Still Work
Even for failed transactions, the database calculates:
- `transaction_fee` - Would-be fee (2%)
- `net_amount` - Would-be net amount
- `is_large_transaction` - Boolean flag
- Balance changes (always 0 for failed)

## Display Locations

Transaction status is displayed in:
1. **Dashboard** (`/`) - Recent Transactions table
2. **Analytics** (`/analytics`) - Large Transactions table

Both use the reusable `<x-badge>` component for consistent styling.

## Database Schema

```sql
CREATE TABLE transaction_logs (
    id BIGINT PRIMARY KEY,
    from_user_id BIGINT,
    to_user_id BIGINT,
    amount DECIMAL(10, 2),
    from_balance_before DECIMAL(10, 2),
    from_balance_after DECIMAL(10, 2),
    to_balance_before DECIMAL(10, 2),
    to_balance_after DECIMAL(10, 2),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',

    -- Generated Columns
    from_balance_change DECIMAL(10, 2) AS (from_balance_after - from_balance_before) STORED,
    to_balance_change DECIMAL(10, 2) AS (to_balance_after - to_balance_before) STORED,
    transaction_fee DECIMAL(10, 2) AS (ROUND(amount * 0.02, 2)) STORED,
    net_amount DECIMAL(10, 2) AS (amount - ROUND(amount * 0.02, 2)) STORED,
    is_large_transaction BOOLEAN AS (CASE WHEN amount >= 100 THEN 1 ELSE 0 END) STORED,

    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

## Testing Failed Transactions

1. **Via Dashboard**:
   - Select a sender with low balance (e.g., John with $50)
   - Try to transfer $100 to one or more beneficiaries
   - See error message AND failed transaction logs created

2. **Via Concurrent Transfers**:
   - Select a sender with moderate balance (e.g., John with $150)
   - Try to transfer $100 to 2 beneficiaries
   - First succeeds, second fails
   - Both are logged with appropriate status

3. **View Failed Transactions**:
   - Go to Dashboard
   - Scroll to "Recent Transactions"
   - Failed transactions show with red "Failed" badge

## Future Enhancements

1. **Retry Mechanism**: Allow users to retry failed transactions
2. **Notifications**: Email/SMS alerts for failed transactions
3. **Fraud Detection**: Flag users with too many failed attempts
4. **Pending Status**: For queued/async transactions
5. **Failed Transaction Report**: Dedicated page for failed transactions
6. **Reason Column**: Store specific failure reason (insufficient_balance, network_error, etc.)

## Code Locations

- **Controller**: `app/Http/Controllers/BankController.php`
- **Service**: `app/Services/BankService.php`
- **Model**: `app/Models/TransactionLog.php`
- **Migration**: `database/migrations/2025_11_06_192301_create_transaction_logs_table.php`
- **Badge Component**: `resources/views/components/badge.blade.php`
- **Dashboard View**: `resources/views/dashboard.blade.php`
- **Analytics View**: `resources/views/analytics.blade.php`
