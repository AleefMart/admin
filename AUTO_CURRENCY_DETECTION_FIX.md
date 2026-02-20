# Auto Currency Detection Fix

## Problems Fixed

### 1. SQL Error
**Error:** `Column not found: 1054 Unknown column 'status' in 'where clause'`

**Cause:** The code was using `where('status', 1)` but the `currencies` table uses `is_active` column instead.

**Fix:** Removed the manual currency selector that was causing the error.

### 2. Manual Currency Selection
**Issue:** Required admin to manually select currency with a button.

**Solution:** Implemented automatic currency detection based on customer's phone number country code.

## How Auto-Detection Works

### Detection Flow
```
Customer View → Check Existing Preference → Detect from Phone → Set Currency → Display Converted Points
```

### Step-by-Step Process

1. **Admin views customer** (`/admin/users/customer/view/43`)

2. **Check existing preference**
   - Query `user_currency_preferences` table
   - If preference exists, use it (don't override)

3. **Auto-detect from phone number**
   - Extract country code from phone (e.g., +971, +880)
   - Map to currency code (971 → AED, 880 → BDT)

4. **Verify and set currency**
   - Check if currency exists in `currencies` table
   - Check if currency `is_active = 1`
   - Create preference in `user_currency_preferences`

5. **Display converted points**
   - Fetch loyalty points in base currency (AED)
   - Convert to customer's currency
   - Show: "3,300 BDT (≈ 100 AED)"

## Phone Number to Currency Mapping

The system automatically detects currency from phone country codes:

| Country Code | Country | Currency |
|--------------|---------|----------|
| +971 | UAE | AED |
| +880 | Bangladesh | BDT |
| +1 | USA/Canada | USD |
| +44 | UK | GBP |
| +91 | India | INR |
| +92 | Pakistan | PKR |
| +966 | Saudi Arabia | SAR |
| +20 | Egypt | EGP |
| +962 | Jordan | JOD |
| +965 | Kuwait | KWD |
| +968 | Oman | OMR |
| +974 | Qatar | QAR |
| +973 | Bahrain | BHD |

## Code Implementation

### Controller Method: `autoDetectCustomerCurrency()`

```php
private function autoDetectCustomerCurrency($customer)
{
    // Check if user already has a currency preference
    $existingPreference = \App\Models\UserCurrencyPreference::where('user_id', $customer->id)->first();
    
    if ($existingPreference) {
        return; // Already has preference, don't override
    }

    // Detect currency from phone number
    $currencyCode = $this->detectCurrencyFromPhone($customer->phone);
    
    // Set currency preference if detected
    if ($currencyCode) {
        $currency = \App\Models\Currency::where('currency_code', $currencyCode)
            ->where('is_active', 1)
            ->first();
            
        if ($currency) {
            \App\Services\CurrencyService::setUserCurrency($currencyCode, $customer->id);
        }
    }
}
```

### Phone Detection Method: `detectCurrencyFromPhone()`

```php
private function detectCurrencyFromPhone($phone)
{
    // Remove any non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Common country code to currency mapping
    $phoneCountryMap = [
        '971' => 'AED',  // UAE
        '880' => 'BDT',  // Bangladesh
        '1' => 'USD',    // USA/Canada
        // ... more mappings
    ];
    
    // Check for matching country codes
    foreach ($phoneCountryMap as $code => $currency) {
        if (strpos($phone, $code) === 0) {
            return $currency;
        }
    }
    
    return null;
}
```

## View Changes

### Before (Manual Selection)
```blade
<form action="{{ route('admin.customer.update-currency', $customer->id) }}" method="POST">
    <select name="currency_code" class="form-control">
        <!-- Currency options -->
    </select>
    <button type="submit">Update</button>
</form>
```

### After (Auto-Detection Display)
```blade
<div class="card mb-3">
    <div class="card-body">
        <p class="mb-0 font-weight-bold">{{ translate('Customer Currency') }}</p>
        @php
            $userCurrency = \App\Services\CurrencyService::getUserCurrency($customer->id);
            $displayCurrency = $userCurrency ? $userCurrency->currency_code : 'AED';
        @endphp
        <small class="text-muted">
            {{ translate('Current currency') }}: <strong>{{ $displayCurrency }}</strong>
            - {{ translate('Auto-detected from customer location') }}
        </small>
    </div>
</div>
```

## Example Scenarios

### Scenario 1: New Customer from Bangladesh
- **Phone:** +8801712345678
- **Detection:** Country code 880 → BDT
- **Result:** Currency set to BDT automatically
- **Display:** Loyalty points shown in BDT

### Scenario 2: Existing Customer with Preference
- **Phone:** +971501234567
- **Existing Preference:** USD
- **Detection:** Skipped (preference exists)
- **Result:** Keeps USD currency
- **Display:** Loyalty points shown in USD

### Scenario 3: Customer from UAE
- **Phone:** +971501234567
- **Detection:** Country code 971 → AED
- **Result:** Currency set to AED
- **Display:** Loyalty points shown in AED (no conversion)

### Scenario 4: Unknown Country Code
- **Phone:** +999123456789
- **Detection:** No match found
- **Result:** Defaults to AED (base currency)
- **Display:** Loyalty points shown in AED

## Database Tables

### 1. `user_currency_preferences`
```sql
CREATE TABLE user_currency_preferences (
    id BIGINT PRIMARY KEY,
    user_id BIGINT,
    guest_id VARCHAR(255),
    currency_code VARCHAR(3),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### 2. `currencies`
```sql
-- Key columns:
currency_code VARCHAR(3)
currency_symbol VARCHAR(10)
exchange_rate DECIMAL(20,8)
is_active BOOLEAN
is_default BOOLEAN
```

## Testing

### Test Case 1: First-time view with Bangladesh phone
```
1. Customer phone: +8801712345678
2. View customer page
3. Expected: Currency auto-set to BDT
4. Expected: Points shown in BDT
```

### Test Case 2: View again (should not override)
```
1. Customer already has BDT preference
2. View customer page again
3. Expected: Keeps BDT (no change)
4. Expected: Points still in BDT
```

### Test Case 3: Customer with UAE phone
```
1. Customer phone: +971501234567
2. View customer page
3. Expected: Currency auto-set to AED
4. Expected: Points shown in AED (no conversion indicator)
```

## Benefits

✅ **No manual intervention** - Currency detected automatically
✅ **One-time detection** - Doesn't override existing preferences
✅ **Phone-based** - Works with existing customer data
✅ **Extensible** - Easy to add more country codes
✅ **Safe** - Only sets if currency is active
✅ **User-friendly** - Customers see prices in their currency

## Limitations & Future Enhancements

### Current Limitations
1. Only detects from phone number
2. Limited to predefined country codes
3. No manual override option for admin

### Future Enhancements
1. **Add country field to users table**
   - Store customer's country explicitly
   - More reliable than phone detection

2. **IP-based detection**
   - Detect country from IP address on registration
   - Use GeoIP services

3. **Admin override option**
   - Add manual currency selector for special cases
   - Keep auto-detection as default

4. **Bulk currency update**
   - Update currency for all customers from a country
   - Useful for new currency additions

5. **Currency change history**
   - Track when and why currency changed
   - Audit trail for compliance

## Files Modified

1. `app/Http/Controllers/Admin/CustomerController.php`
   - Added `autoDetectCustomerCurrency()` method
   - Added `detectCurrencyFromPhone()` method
   - Updated `view()` method to call auto-detection

2. `resources/views/admin-views/customer/customer-view.blade.php`
   - Removed manual currency selector form
   - Added auto-detected currency display
   - Fixed `status` column error

## Troubleshooting

### Issue: Currency not detecting
**Check:**
1. Customer phone number format
2. Country code in phone number
3. Currency exists in `currencies` table
4. Currency `is_active = 1`

### Issue: Wrong currency detected
**Solution:**
1. Check phone number country code
2. Update `phoneCountryMap` in controller
3. Manually set preference in database

### Issue: Points not converting
**Check:**
1. Currency preference exists in `user_currency_preferences`
2. Exchange rate set in `currencies` table
3. `LoyaltyPointCurrencyService` is working

## SQL Queries for Debugging

### Check customer's currency preference
```sql
SELECT ucp.*, c.currency_symbol, c.exchange_rate
FROM user_currency_preferences ucp
LEFT JOIN currencies c ON ucp.currency_code = c.currency_code
WHERE ucp.user_id = 43;
```

### Check active currencies
```sql
SELECT currency_code, currency_symbol, exchange_rate, is_active
FROM currencies
WHERE is_active = 1
ORDER BY currency_code;
```

### Manually set currency for testing
```sql
INSERT INTO user_currency_preferences (user_id, currency_code, created_at, updated_at)
VALUES (43, 'BDT', NOW(), NOW())
ON DUPLICATE KEY UPDATE currency_code = 'BDT', updated_at = NOW();
```
