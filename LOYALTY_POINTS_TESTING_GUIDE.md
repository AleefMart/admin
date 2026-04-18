# Loyalty Points Fix - Testing Guide

## Quick Testing Steps

### Prerequisites
- PHP project running (`php artisan serve`)
- Database accessible
- Test user account with known loyalty points balance
- Test store with products that have loyalty points configured

---

## Test 1: Verify Immediate Points Addition

### Step 1: Check Current Balance
```sql
-- Note the current balance
SELECT id, f_name, l_name, loyalty_point 
FROM users 
WHERE id = YOUR_USER_ID;
```

**Record**: Current balance = `_______` points

### Step 2: Place an Order
1. Login to frontend as test user
2. Add products with loyalty points to cart
3. Complete checkout and place order
4. **Note the loyalty points shown for the products**

**Expected Points**: `_______` points

### Step 3: Check Database Immediately
```sql
-- Check loyalty_point_transactions (should have status=1)
SELECT 
    id,
    user_id,
    transaction_type,
    credit,
    status,
    balance,
    created_at
FROM loyalty_point_transactions
WHERE user_id = YOUR_USER_ID
ORDER BY created_at DESC
LIMIT 1;
```

**✅ Expected Results**:
- `transaction_type` = 'order_place'
- `credit` = points from products
- `status` = **1** (active, not 0)
- `balance` = old balance + credit
- `created_at` = just now

### Step 4: Check User Balance
```sql
SELECT id, loyalty_point 
FROM users 
WHERE id = YOUR_USER_ID;
```

**✅ Expected**: `loyalty_point` = old balance + points from order

### Step 5: Check Store Coin Deduction
```sql
-- Check store_coin_transactions (should have status=1)
SELECT 
    id,
    store_id,
    user_id,
    debit,
    status,
    current_coin,
    created_at
FROM store_coin_transactions
WHERE user_id = YOUR_USER_ID
ORDER BY created_at DESC
LIMIT 1;
```

**✅ Expected Results**:
- `debit` = points from products
- `status` = **1** (active, not 0)
- `current_coin` = store's new balance after deduction

### Step 6: Check Frontend Display
1. Go to user profile → Loyalty Points page
2. Check the balance displayed

**✅ Expected**: Points should show immediately (no need to wait 7 days)

---

## Test 2: Verify No Duplicate Points

### Step 1: Wait for Background Job
The `ReleaseOrderPointNextSevenDays` job runs 7 days after order creation. For testing, you can manually trigger it:

```bash
# Option A: Run queue worker to process jobs
php artisan queue:work --once

# Option B: Manually dispatch the job (in tinker)
php artisan tinker
$order = App\Models\Order::find(ORDER_ID);
App\Jobs\ReleaseOrderPointNextSevenDays::dispatch($order);
exit
```

### Step 2: Check Logs
```bash
# Check Laravel logs
tail -f storage/logs/laravel.log
```

**✅ Expected Log Message**:
```
Loyalty points already added for order: ORDER_ID (status=1) or store coin not found. Skipping final calculation.
```

### Step 3: Verify No Duplicate Points
```sql
-- Check user balance hasn't changed
SELECT id, loyalty_point 
FROM users 
WHERE id = YOUR_USER_ID;
```

**✅ Expected**: Balance should be the same as after Step 1 (no duplicate addition)

```sql
-- Check no duplicate transactions
SELECT COUNT(*) as count
FROM loyalty_point_transactions
WHERE user_id = YOUR_USER_ID
AND transaction_type = 'order_place'
AND JSON_EXTRACT(payload, '$.order_id') = ORDER_ID;
```

**✅ Expected**: `count = 1` (only one transaction, no duplicates)

---

## Test 3: Multiple Orders

### Test Scenario
Place 3 orders with different point amounts and verify accumulation.

### Step 1: Place Order 1 (e.g., 10 points)
- Check balance increases by 10
- Verify status=1 in database

### Step 2: Place Order 2 (e.g., 25 points)
- Check balance increases by 25 (total +35 from start)
- Verify status=1 in database

### Step 3: Place Order 3 (e.g., 15 points)
- Check balance increases by 15 (total +50 from start)
- Verify status=1 in database

### Verification Query
```sql
SELECT 
    user_id,
    SUM(credit) as total_earned,
    COUNT(*) as transaction_count
FROM loyalty_point_transactions
WHERE user_id = YOUR_USER_ID
AND transaction_type = 'order_place'
AND created_at > NOW() - INTERVAL 1 HOUR
GROUP BY user_id;
```

**✅ Expected**: 
- `total_earned` = 50 (10 + 25 + 15)
- `transaction_count` = 3

---

## Test 4: Frontend Currency Conversion

### Test Scenario
Verify loyalty points convert correctly when changing countries.

### Step 1: Check Points in UAE (AED)
1. Select UAE as country
2. Go to loyalty points page
3. Note the points value

**Example**: 100 points in AED

### Step 2: Switch to Bangladesh (BDT)
1. Change country to Bangladesh
2. Check loyalty points page

**✅ Expected**: Points should convert using exchange rate
- Formula: `(100 / 3.67) * 122.43 = 3,336 BDT`

### Step 3: Switch to USA (USD)
1. Change country to USA
2. Check loyalty points page

**✅ Expected**: Points should convert to USD
- Formula: `(100 / 3.67) * 1 = 27.25 USD`

---

## Test 5: Order Cancellation (Edge Case)

### Test Scenario
Verify what happens if order is cancelled after points are added.

### Step 1: Place Order
- Note points added (e.g., 20 points)
- Verify balance increased

### Step 2: Cancel Order
- Cancel the order from admin panel or vendor panel

### Step 3: Check Points
```sql
SELECT id, loyalty_point 
FROM users 
WHERE id = YOUR_USER_ID;
```

**⚠️ Note**: Current implementation does NOT automatically deduct points on cancellation. This may need to be addressed separately if required.

---

## SQL Queries for Quick Verification

### Check All Recent Transactions
```sql
SELECT 
    lpt.id,
    lpt.user_id,
    u.f_name,
    lpt.transaction_type,
    lpt.credit,
    lpt.debit,
    lpt.status,
    lpt.balance,
    lpt.created_at
FROM loyalty_point_transactions lpt
JOIN users u ON lpt.user_id = u.id
WHERE lpt.transaction_type = 'order_place'
AND lpt.created_at > NOW() - INTERVAL 1 DAY
ORDER BY lpt.created_at DESC;
```

### Check Store Coin Balance
```sql
SELECT 
    s.id,
    s.name,
    s.coin as current_balance,
    (SELECT SUM(credit) FROM store_coin_transactions WHERE store_id = s.id) as total_credited,
    (SELECT SUM(debit) FROM store_coin_transactions WHERE store_id = s.id) as total_debited
FROM stores s
WHERE s.id = YOUR_STORE_ID;
```

### Check for Pending Transactions (Should Be 0)
```sql
SELECT 
    COUNT(*) as pending_count,
    SUM(credit) as pending_points
FROM loyalty_point_transactions
WHERE transaction_type = 'order_place'
AND status = 0
AND created_at > '2026-04-18 00:00:00'; -- After fix deployment
```

**✅ Expected**: `pending_count = 0` for all new orders

---

## Troubleshooting

### Issue: Points Not Added
**Check**:
1. Is loyalty points system enabled?
   ```sql
   SELECT * FROM business_settings WHERE key = 'loyalty_point_status';
   ```
   Should be `value = 1`

2. Do products have loyalty points configured?
   ```sql
   SELECT id, name, coin FROM items WHERE id IN (PRODUCT_IDS);
   ```
   Should have `coin > 0`

3. Check Laravel logs:
   ```bash
   tail -f storage/logs/laravel.log
   ```

### Issue: Duplicate Points
**Check**:
1. Verify status in database:
   ```sql
   SELECT status FROM loyalty_point_transactions 
   WHERE user_id = USER_ID 
   AND JSON_EXTRACT(payload, '$.order_id') = ORDER_ID;
   ```
   Should be `status = 1`

2. Check if job ran multiple times:
   ```bash
   grep "ReleaseOrderPointNextSevenDays" storage/logs/laravel.log
   ```

### Issue: Store Coins Not Debited
**Check**:
1. Verify store coin transaction:
   ```sql
   SELECT * FROM store_coin_transactions 
   WHERE user_id = USER_ID 
   AND JSON_EXTRACT(payload, '$.order_id') = ORDER_ID;
   ```

2. Check store balance:
   ```sql
   SELECT id, name, coin FROM stores WHERE id = STORE_ID;
   ```

---

## Success Criteria

✅ **All tests pass if**:
1. Points added immediately after order (status=1)
2. User balance increases immediately
3. Store coins debited immediately
4. No duplicate points after 7 days
5. Frontend displays points correctly
6. Currency conversion works correctly
7. Multiple orders accumulate correctly

---

## Rollback Instructions

If tests fail and you need to rollback:

1. **Revert code changes**:
   ```bash
   git checkout HEAD -- app/Services/CoinService.php
   git checkout HEAD -- app/Services/OrderService.php
   ```

2. **Clear cache**:
   ```bash
   php artisan cache:clear
   php artisan config:clear
   ```

3. **Restart queue workers**:
   ```bash
   php artisan queue:restart
   ```

---

## Contact

If you encounter any issues during testing:
- Check `storage/logs/laravel.log` for error messages
- Review the investigation document: `LOYALTY_POINTS_NOT_ADDING_INVESTIGATION.md`
- Review the fix documentation: `LOYALTY_POINTS_FIX_APPLIED.md`

---

**Testing Date**: _____________  
**Tested By**: _____________  
**Result**: ☐ Pass ☐ Fail  
**Notes**: _____________________________________________
