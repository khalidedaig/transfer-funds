# Part 1: Understanding Race Conditions and Concurrency in Banking Applications

## Table of Contents

1. [Introduction](#introduction)
2. [What is a Race Condition?](#what-is-a-race-condition)
3. [Real-World Banking Example](#real-world-banking-example)
4. [The Problem Without Locking](#the-problem-without-locking)
5. [Solution: Pessimistic Locking](#solution-pessimistic-locking)
6. [Laravel Implementation](#laravel-implementation)
7. [Testing Race Conditions](#testing-race-conditions)
8. [Best Practices](#best-practices)

---

## Introduction

In concurrent systems, **race conditions** occur when multiple processes try to access and modify shared data simultaneously. In banking applications, this can lead to:

- **Incorrect balances** (money appearing or disappearing)
- **Double spending** (spending more than available)
- **Lost updates** (one transaction overwriting another)
- **Data inconsistency** (database state doesn't match reality)

This article explains race conditions with practical examples from our Lock Bank application.

---

## What is a Race Condition?

A **race condition** happens when:

1. Two or more processes read the same data
2. They both make decisions based on that data
3. They both try to update the data
4. The final result depends on the **timing** (who "wins the race")

### Simple Analogy

Imagine two people (Alice and Bob) trying to withdraw money from the same ATM account:

```
Account Balance: $100

Alice checks balance → sees $100
Bob checks balance → sees $100
Alice withdraws $80 → balance should be $20
Bob withdraws $80 → balance should be... $20? or -$60?
```

If there's no locking mechanism, both might succeed, resulting in a balance of -$60!

---

## Real-World Banking Example

### Scenario: Multiple Beneficiaries

John has **$500** in his account and wants to send:
- $300 to Alice
- $300 to Bob

**Total needed:** $600 (but John only has $500)

### What Should Happen ✅

The system should:
1. Calculate total required: $300 + $300 = $600
2. Check John's balance: $500
3. Reject the transaction: "Insufficient balance"

### What Could Go Wrong ❌ (Without Locking)

If we process transfers concurrently without proper locking:

```
Timeline:

T1: Thread 1 starts → Transfer $300 to Alice
T2: Thread 2 starts → Transfer $300 to Bob

T3: Thread 1 reads John's balance → $500 ✓ (enough for $300)
T4: Thread 2 reads John's balance → $500 ✓ (enough for $300)

T5: Thread 1 deducts $300 → John now has $200
T6: Thread 2 deducts $300 → John now has -$100 ❌

Result: John spent $600 when he only had $500!
```

This is a **critical race condition** that can lead to:
- Negative balances
- Financial loss
- Audit failures
- Legal issues

---

## The Problem Without Locking

Let's see the vulnerable code:

### ❌ Vulnerable Implementation

```php
public function transfer(int $fromUserId, int $toUserId, float $amount): bool
{
    // NO LOCKING - VULNERABLE TO RACE CONDITIONS

    $fromUser = User::find($fromUserId);
    $toUser = User::find($toUserId);

    // Multiple threads can reach here simultaneously
    if ($fromUser->balance < $amount) {
        return false;
    }

    // Race condition here! Balance might change between check and update
    $fromUser->balance -= $amount;
    $fromUser->save();

    $toUser->balance += $amount;
    $toUser->save();

    return true;
}
```

### Why This Fails

```
Concurrent Execution:

Request 1:                          Request 2:
─────────────────────────────────────────────────────────────
Read balance: $500
                                    Read balance: $500
Check: $500 >= $300 ✓
                                    Check: $500 >= $300 ✓
Deduct: $500 - $300 = $200
Save: balance = $200
                                    Deduct: $500 - $300 = $200
                                    Save: balance = $200 ❌

Final balance: $200 (should be -$100 or rejected)
```

**Request 2 overwrites Request 1's changes!**

---

## Solution: Pessimistic Locking

**Pessimistic locking** prevents race conditions by locking the database row during a transaction.

### How It Works

```
Request 1:                          Request 2:
─────────────────────────────────────────────────────────────
Start transaction
Lock John's row (balance: $500)
                                    Start transaction
                                    Try to lock John's row...
                                    ⏳ WAITING (row is locked)
Check: $500 >= $300 ✓
Deduct: $500 - $300 = $200
Save: balance = $200
Commit & unlock
                                    ✓ Lock acquired (balance: $200)
                                    Check: $200 >= $300 ❌
                                    Reject: Insufficient funds
                                    Rollback & unlock
```

### Key Benefits

1. **Serialization**: Transactions execute one at a time on the same row
2. **Consistency**: Second transaction sees the updated balance
3. **Safety**: Impossible to double-spend

---

## Laravel Implementation

### ✅ Safe Implementation with Locking

**File:** `app/Services/BankService.php`

```php
use Illuminate\Support\Facades\DB;

public function transfer(int $fromUserId, int $toUserId, float $amount): bool
{
    return DB::transaction(function () use ($fromUserId, $toUserId, $amount) {
        // PESSIMISTIC LOCKING - Prevents race conditions
        $fromUser = User::where('id', $fromUserId)
            ->lockForUpdate()  // 🔒 Lock this row
            ->first();

        $toUser = User::where('id', $toUserId)
            ->lockForUpdate()  // 🔒 Lock this row
            ->first();

        if (!$fromUser || !$toUser) {
            return false;
        }

        // Now safe - no other transaction can modify these rows
        if ($fromUser->balance < $amount) {
            TransactionLog::create([
                'from_user_id' => $fromUserId,
                'to_user_id' => $toUserId,
                'amount' => $amount,
                'status' => 'failed',
                'from_balance_before' => $fromUser->balance,
                'from_balance_after' => $fromUser->balance,
                'to_balance_before' => $toUser->balance,
                'to_balance_after' => $toUser->balance,
            ]);

            return false;
        }

        $fromBalanceBefore = $fromUser->balance;
        $toBalanceBefore = $toUser->balance;

        $fromUser->balance -= $amount;
        $fromUser->save();

        $toUser->balance += $amount;
        $toUser->save();

        TransactionLog::create([
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'amount' => $amount,
            'status' => 'completed',
            'from_balance_before' => $fromBalanceBefore,
            'from_balance_after' => $fromUser->balance,
            'to_balance_before' => $toBalanceBefore,
            'to_balance_after' => $toUser->balance,
        ]);

        return true;
    });
}
```

### Key Components

1. **`DB::transaction()`**: Wraps everything in a database transaction
2. **`lockForUpdate()`**: Acquires row-level lock
3. **Transaction log**: Records both success and failure
4. **Automatic rollback**: If anything fails, all changes are undone

---

## Testing Race Conditions

### Manual Testing with Concurrent Requests

**File:** `app/Http/Controllers/BankController.php`

```php
use Illuminate\Support\Facades\Concurrency;

public function transferFunds(Request $request)
{
    $validated = $request->validate([
        'from' => 'required|exists:users,id',
        'beneficiary' => 'required|array|min:1',
        'beneficiary.*' => 'exists:users,id',
        'amount' => 'required|numeric|min:0.01',
    ]);

    $from = $validated['from'];
    $amount = $validated['amount'];
    $beneficiaries = $validated['beneficiary'];

    // 🚀 CONCURRENT EXECUTION - Tests race condition handling
    $results = Concurrency::run(
        array_map(fn($beneficiary) => function () use ($from, $beneficiary, $amount) {
            return $this->bankService->transfer(
                $from,
                $beneficiary,
                $amount
            );
        }, $beneficiaries)
    );

    $successCount = count(array_filter($results));
    $failureCount = count($beneficiaries) - $successCount;

    if ($successCount > 0) {
        return back()->with('success', "Transferred successfully to {$successCount} beneficiary(ies)");
    }

    return back()->with('error', "All transfers failed. Check your balance.");
}
```

### What Happens

```php
// John transfers $300 each to Alice and Bob (needs $600, has $500)

Concurrency::run([
    fn() => transfer(John → Alice, $300),  // Runs in parallel
    fn() => transfer(John → Bob, $300),    // Runs in parallel
]);

// With locking:
// 1. First transfer locks John's row
// 2. Second transfer waits
// 3. First completes: John has $200
// 4. Second checks: $200 < $300 → FAIL ✓
```

### Testing Script

Create a test to verify locking behavior:

```php
// tests/Feature/RaceConditionTest.php

use Tests\TestCase;
use App\Models\User;
use App\Services\BankService;
use Illuminate\Support\Facades\Concurrency;

class RaceConditionTest extends TestCase
{
    public function test_prevents_double_spending()
    {
        $john = User::factory()->create(['balance' => 500]);
        $alice = User::factory()->create(['balance' => 0]);
        $bob = User::factory()->create(['balance' => 0]);

        $service = new BankService();

        // Try to spend $300 twice (total $600, but only have $500)
        $results = Concurrency::run([
            fn() => $service->transfer($john->id, $alice->id, 300),
            fn() => $service->transfer($john->id, $bob->id, 300),
        ]);

        $john->refresh();

        // Assertions
        $successCount = count(array_filter($results));

        $this->assertEquals(1, $successCount, 'Only one transfer should succeed');
        $this->assertEquals(200, $john->balance, 'Balance should be $200');
        $this->assertGreaterThanOrEqual(0, $john->balance, 'Balance must never be negative');
    }
}
```

---

## Best Practices

### 1. Always Use Transactions

```php
// ✅ GOOD
DB::transaction(function () {
    // Your code here
});

// ❌ BAD
// No transaction wrapper
```

### 2. Lock in Consistent Order

```php
// ✅ GOOD - Prevents deadlocks
$users = User::whereIn('id', [$id1, $id2])
    ->orderBy('id')  // Always lock in same order
    ->lockForUpdate()
    ->get();

// ❌ BAD - Can cause deadlocks
$user1 = User::find($id1)->lockForUpdate();
$user2 = User::find($id2)->lockForUpdate();
```

### 3. Keep Transactions Short

```php
// ✅ GOOD
DB::transaction(function () {
    $user = User::lockForUpdate()->find($id);
    $user->balance -= 100;
    $user->save();
});

// ❌ BAD - Long-running transaction
DB::transaction(function () {
    $user = User::lockForUpdate()->find($id);
    sleep(10);  // Holds lock for 10 seconds!
    $user->balance -= 100;
    $user->save();
});
```

### 4. Log All Attempts

```php
// Log both success AND failure
TransactionLog::create([
    'status' => $success ? 'completed' : 'failed',
    // ... other fields
]);
```

### 5. Handle Lock Timeouts

```php
try {
    DB::transaction(function () {
        // Your code
    });
} catch (\Illuminate\Database\QueryException $e) {
    if ($e->getCode() === '40001') {  // Deadlock
        // Retry or log
    }
}
```

---

## Common Pitfalls

### ❌ Checking Balance Outside Transaction

```php
// BAD - Race condition between check and transaction
if ($user->balance >= $amount) {
    DB::transaction(function () use ($user, $amount) {
        $user->balance -= $amount;
        $user->save();
    });
}
```

### ✅ Check Inside Transaction with Lock

```php
// GOOD - Check and update are atomic
DB::transaction(function () use ($userId, $amount) {
    $user = User::lockForUpdate()->find($userId);

    if ($user->balance >= $amount) {
        $user->balance -= $amount;
        $user->save();
    }
});
```

### ❌ Forgetting to Lock All Affected Rows

```php
// BAD - Only locking sender
DB::transaction(function () {
    $from = User::lockForUpdate()->find($fromId);
    $to = User::find($toId);  // Not locked! ❌

    $from->balance -= $amount;
    $to->balance += $amount;

    $from->save();
    $to->save();
});
```

---

## Summary

### Key Takeaways

1. **Race conditions** happen when concurrent processes access shared data
2. **Pessimistic locking** (`lockForUpdate()`) prevents race conditions
3. Always wrap locks in **database transactions**
4. Lock **all affected rows**, not just some
5. Keep transactions **short** to minimize lock contention
6. **Test** with concurrent requests using Laravel's `Concurrency` facade
7. **Log everything** for audit and debugging

### When to Use Locking

| Scenario | Use Locking? |
|----------|-------------|
| Reading data only | ❌ No |
| Updating a single user's own profile | ⚠️ Maybe (if data is critical) |
| Financial transactions | ✅ Yes (always) |
| Inventory management | ✅ Yes (to prevent overselling) |
| Concurrent writes to same row | ✅ Yes |

---

## Next Steps

In **Part 2**, we'll explore how to optimize database performance using:
- SQL Generated Columns (database-level calculations)
- Database Views (aggregating statistics)
- Performance benchmarking

[Continue to Part 2: Performance Optimization →](./part-2-performance-optimization.md)

---

## Related Files

- `app/Services/BankService.php` - Transfer logic with locking
- `app/Http/Controllers/BankController.php` - Concurrent execution
- `app/Models/TransactionLog.php` - Transaction logging
- `tests/Feature/RaceConditionTest.php` - Testing example
- `CLAUDE.md` - Project overview

---

**Last Updated:** 2025-11-06
