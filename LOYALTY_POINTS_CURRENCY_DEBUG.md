# Loyalty Points Currency Conversion - Debugging Guide

## Issue
Loyalty points are not changing when customer location/currency is changed in admin panel.

## How It Works

### 1. Data Storage
- Loyalty points are stored in **base currency (AED)** in `users.loyalty_point` column
- User currency preference is stored in `user_currency_preferences` table
- Currency exchange rates are stored in `currencies` table

### 2. Display Logic
When viewing customer details in admin:
1. Controller fetches customer data
2. Calls `LoyaltyPointCurrencyService::getUserLoyaltyPoints($userId)`
3. Service checks user's currency preference
4. Converts points from AED to user's currency
5. Returns converted points + base points

### 3. Currency Preference Flow
```
User Currency Preference → Currency Exchange Rate → Converted Points
```

## Troubleshooting Steps

### Step 1: Check if user has currency preference
```sql
SELECT * FROM user_currency_preferences WHERE user_id = 43;
```

**Expected:** Should return a row with `currency_code` (e.g., 'BDT', 'USD')
**If empty:** User has no currency preference set (will default to AED)

### Step 2: Check currency exchange rates
```sql
SELECT * FROM currencies WHERE currency_code IN ('AED', 'BDT', 'USD');
```

**Expected:** Should show exchange rates for each currency
**Example:**
- AED: exchange_rate = 1.0 (base currency)
- BDT: exchange_rate = 33.0 (1 AED = 33 BDT)
- USD: exchange_rate = 0.27 (1 AED = 0.27 USD)

### Step 3: Check customer's loyalty points
```sql
SELECT id, f_name, loyalty_point FROM users WHERE id = 43;
```

**Expected:** Should show loyalty_point value (stored in AED)

### Step 4: Test conversion manually
If user has 100 AED points and currency is BDT (rate = 33):
- Converted points = 100 * 33 = 3,300 BDT points

## How to Set User Currency Preference

### Option 1: Via API (Customer App)
```php
POST /api/v1/customer/currency/set
{
    "currency_code": "BDT"
}
```

### Option 2: Via Database (Admin)
```sql
INSERT INTO user_currency_preferences (user_id, currency_code, created_at, updated_at)
VALUES (43, 'BDT', NOW(), NOW())
ON DUPLICATE KEY UPDATE currency_code = 'BDT', updated_at = NOW();
```

### Option 3: Create Admin Interface
Add a currency selector in customer edit page:
1. Add dropdown with available currencies
2. On save, update `user_currency_preferences` table
3. Redirect back to customer view

## Expected Behavior

### Scenario 1: User with AED preference
- Database: 100 points
- Display: 100 AED points

### Scenario 2: User with BDT preference (rate = 33)
- Database: 100 points (AED)
- Display: 3,300 BDT points (≈ 100 AED points)

### Scenario 3: User with no preference
- Database: 100 points
- Display: 100 AED points (default)

## Current Implementation

### Controller: `app/Http/Controllers/Admin/CustomerController.php`
```php
public function view(Request $request, $id)
{
    // ... existing code ...
    
    // Get loyalty points with currency conversion
    $loyaltyPointsData = \App\Services\LoyaltyPointCurrencyService::getUserLoyaltyPoints($id);
    
    return view('admin-views.customer.customer-view', compact('customer', 'orders', 'total_order_amount', 'loyaltyPointsData'));
}
```

### View: `resources/views/admin-views/customer/customer-view.blade.php`
```blade
<h2 class="title"> 
    {{ number_format($loyaltyPointsData['points'] ?? $customer->loyalty_point ?? 0, 0) }}
    @if(isset($loyaltyPointsData) && $loyaltyPointsData['currency'] !== 'AED')
        <small class="text-muted">{{ $loyaltyPointsData['currency'] }}</small>
    @endif
</h2>
<div class="subtitle">
    {{translate('messages.loyalty_point')}}
    @if(isset($loyaltyPointsData) && $loyaltyPointsData['currency'] !== 'AED')
        <br>
        <small class="text-muted">(≈ {{ number_format($loyaltyPointsData['base_points'], 0) }} AED)</small>
    @endif
</div>
```

## Testing

### Test Case 1: View customer with no currency preference
1. Go to `/admin/users/customer/view/43`
2. Check loyalty points display
3. **Expected:** Shows points in AED (no conversion)

### Test Case 2: Set currency preference and view
1. Run SQL: `INSERT INTO user_currency_preferences (user_id, currency_code) VALUES (43, 'BDT')`
2. Go to `/admin/users/customer/view/43`
3. **Expected:** Shows converted points in BDT with AED equivalent

### Test Case 3: Change currency preference
1. Update SQL: `UPDATE user_currency_preferences SET currency_code = 'USD' WHERE user_id = 43`
2. Refresh `/admin/users/customer/view/43`
3. **Expected:** Shows converted points in USD with AED equivalent

## Common Issues

### Issue 1: Points not converting
**Cause:** User has no currency preference
**Solution:** Set currency preference in `user_currency_preferences` table

### Issue 2: Wrong conversion rate
**Cause:** Currency exchange rate not set or incorrect
**Solution:** Update exchange rate in `currencies` table

### Issue 3: Service not found error
**Cause:** LoyaltyPointCurrencyService class not loaded
**Solution:** Run `composer dump-autoload`

### Issue 4: Migration not run
**Cause:** Currency tables don't exist
**Solution:** Run `php artisan migrate`

## Next Steps

To make this feature complete, you should:

1. **Add currency selector in customer edit page**
   - Allow admin to set customer's preferred currency
   - Update `user_currency_preferences` on save

2. **Add bulk currency update**
   - Allow admin to set currency for multiple customers based on country

3. **Auto-detect currency from location**
   - When customer registers, auto-set currency based on IP/location

4. **Add currency change history**
   - Track when and why currency was changed
