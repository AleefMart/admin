# Country-Based Currency Display Fix

## Problem
Loyalty points were showing the same value (2,180) regardless of which country was selected in the admin panel:
- Bangladesh selected → 2,180 points (should be ~71,940 BDT if base is AED)
- UAE selected → 2,180 points (correct in AED)

## Root Cause
The system was trying to use customer's personal currency preference instead of the admin's selected country filter. The admin panel has a country selector at the top that should affect all displayed values.

## Solution
Changed the loyalty points display to use the **admin's selected country currency** from the session, not the customer's personal preference.

## How It Works Now

### Flow
```
Admin Selects Country → Session Stores Country Code → Get Country Currency → Convert Loyalty Points → Display
```

### Step-by-Step

1. **Admin selects country** from dropdown (e.g., Bangladesh)
   - Session stores: `selected_country = 'BD'`

2. **Customer view loads** (`/admin/users/customer/view/43`)
   - Controller reads `session('selected_country')`
   - Looks up country: BD → Bangladesh
   - Gets currency: Bangladesh → BDT

3. **Loyalty points converted**
   - Base points: 2,180 AED (from database)
   - Exchange rate: 1 AED = 33 BDT
   - Converted: 2,180 × 33 = 71,940 BDT

4. **Display shows**
   - "71,940 BDT (≈ 2,180 AED)"

## Code Changes

### Controller (`app/Http/Controllers/Admin/CustomerController.php`)

**Before:**
```php
// Used customer's personal currency preference
$loyaltyPointsData = \App\Services\LoyaltyPointCurrencyService::getUserLoyaltyPoints($id);
```

**After:**
```php
// Use admin's selected country currency
$selectedCountryCode = session('selected_country', 'AE');
$targetCurrency = null;

if ($selectedCountryCode && $selectedCountryCode !== 'all') {
    $country = \App\Models\Country::where('iso2', $selectedCountryCode)->first();
    if ($country && $country->currency_code) {
        $targetCurrency = $country->currency_code;
    }
}

// Pass target currency to conversion service
$loyaltyPointsData = \App\Services\LoyaltyPointCurrencyService::getUserLoyaltyPoints($id, $targetCurrency);
```

### View (`resources/views/admin-views/customer/customer-view.blade.php`)

**Updated currency info card:**
```blade
<div class="card mb-3">
    <div class="card-body">
        @php
            $selectedCountryCode = session('selected_country', 'AE');
            $displayCurrency = 'AED';
            
            if ($selectedCountryCode && $selectedCountryCode !== 'all') {
                $country = \App\Models\Country::where('iso2', $selectedCountryCode)->first();
                if ($country) {
                    $displayCurrency = $country->currency_code;
                }
            }
        @endphp
        <small class="text-muted">
            {{ translate('Showing values in') }}: <strong>{{ $displayCurrency }}</strong>
            - {{ translate('Based on selected country filter') }}
        </small>
    </div>
</div>
```

## Example Scenarios

### Scenario 1: Bangladesh Selected
**Admin Action:**
- Selects "Bangladesh" from country dropdown

**Session:**
```php
'selected_country' => 'BD'
```

**Result:**
- Currency: BDT
- Exchange Rate: 33 (1 AED = 33 BDT)
- Customer has: 2,180 AED points
- Display: **71,940 BDT** (≈ 2,180 AED)

### Scenario 2: UAE Selected
**Admin Action:**
- Selects "United Arab Emirates" from country dropdown

**Session:**
```php
'selected_country' => 'AE'
```

**Result:**
- Currency: AED (base currency)
- Exchange Rate: 1
- Customer has: 2,180 AED points
- Display: **2,180 AED** (no conversion)

### Scenario 3: USA Selected
**Admin Action:**
- Selects "United States" from country dropdown

**Session:**
```php
'selected_country' => 'US'
```

**Result:**
- Currency: USD
- Exchange Rate: 0.27 (1 AED = 0.27 USD)
- Customer has: 2,180 AED points
- Display: **589 USD** (≈ 2,180 AED)

### Scenario 4: "All Countries" Selected
**Admin Action:**
- Selects "All Countries" from dropdown

**Session:**
```php
'selected_country' => 'all'
```

**Result:**
- Currency: AED (default/base)
- Exchange Rate: 1
- Customer has: 2,180 AED points
- Display: **2,180 AED**

## Session Variables Used

| Variable | Description | Example |
|----------|-------------|---------|
| `selected_country` | ISO2 country code | 'BD', 'AE', 'US', 'all' |
| `selected_currency` | Currency code | 'BDT', 'AED', 'USD' |
| `selected_country_name` | Country name | 'Bangladesh', 'UAE' |

## Database Tables

### 1. `countries` table
```sql
iso2 VARCHAR(2)          -- 'BD', 'AE', 'US'
name VARCHAR(255)        -- 'Bangladesh', 'UAE'
currency_code VARCHAR(3) -- 'BDT', 'AED', 'USD'
currency_symbol VARCHAR(10) -- '৳', 'د.إ', '$'
```

### 2. `currencies` table
```sql
currency_code VARCHAR(3)     -- 'BDT', 'AED', 'USD'
currency_symbol VARCHAR(10)  -- '৳', 'د.إ', '$'
exchange_rate DECIMAL(20,8)  -- 33.0, 1.0, 0.27
is_active BOOLEAN            -- 1 or 0
```

### 3. `users` table
```sql
loyalty_point INT -- Stored in base currency (AED)
```

## Testing

### Test Case 1: Switch from UAE to Bangladesh
```
1. Select "United Arab Emirates" from dropdown
2. View customer with 2,180 points
3. Expected: "2,180 AED"
4. Select "Bangladesh" from dropdown
5. Refresh page
6. Expected: "71,940 BDT (≈ 2,180 AED)"
```

### Test Case 2: Switch from Bangladesh to USA
```
1. Select "Bangladesh" from dropdown
2. View customer with 2,180 points
3. Expected: "71,940 BDT (≈ 2,180 AED)"
4. Select "United States" from dropdown
5. Refresh page
6. Expected: "589 USD (≈ 2,180 AED)"
```

### Test Case 3: Select "All Countries"
```
1. Select "All Countries" from dropdown
2. View customer with 2,180 points
3. Expected: "2,180 AED" (base currency, no conversion)
```

## Benefits

✅ **Consistent with country filter** - All values shown in selected country's currency
✅ **Real-time conversion** - Changes immediately when country is switched
✅ **Admin-centric** - Based on admin's view, not customer's preference
✅ **Clear indication** - Shows which currency is being displayed
✅ **Base currency reference** - Always shows AED equivalent for reference

## Important Notes

### Why Session-Based?
The admin panel uses a country filter at the top to filter all data (stores, orders, customers, etc.) by country. The loyalty points should follow the same pattern and display in the selected country's currency.

### Customer's Personal Preference
This change means the customer's personal currency preference (if they have one) is NOT used in the admin panel. The admin always sees values in the selected country's currency. This is intentional for consistency.

### API vs Admin Panel
- **Admin Panel**: Uses session's selected country currency
- **Customer API**: Uses customer's personal currency preference
- **Mobile App**: Uses customer's personal currency preference

## Files Modified

1. `app/Http/Controllers/Admin/CustomerController.php`
   - Updated `view()` method to use session's selected country
   - Removed auto-detection methods (not needed)

2. `resources/views/admin-views/customer/customer-view.blade.php`
   - Updated currency info card to show selected country's currency
   - Changed messaging to indicate it's based on country filter

## Troubleshooting

### Issue: Points still not converting
**Check:**
1. Country is selected in dropdown (not "All Countries")
2. Country has a currency_code in `countries` table
3. Currency exists in `currencies` table with `is_active = 1`
4. Exchange rate is set correctly

### Issue: Wrong conversion rate
**Solution:**
```sql
-- Check exchange rate
SELECT currency_code, exchange_rate FROM currencies WHERE currency_code = 'BDT';

-- Update if needed
UPDATE currencies SET exchange_rate = 33.0 WHERE currency_code = 'BDT';
```

### Issue: Session not persisting
**Check:**
1. Session driver is configured correctly
2. Session middleware is active
3. Country selector is working (check browser console)

## SQL Queries for Debugging

### Check session country
```php
// In controller or view
dd(session('selected_country'));
```

### Check country and currency
```sql
SELECT c.iso2, c.name, c.currency_code, cur.exchange_rate
FROM countries c
LEFT JOIN currencies cur ON c.currency_code = cur.currency_code
WHERE c.iso2 = 'BD';
```

### Check customer's loyalty points
```sql
SELECT id, f_name, l_name, loyalty_point, phone
FROM users
WHERE id = 43;
```
