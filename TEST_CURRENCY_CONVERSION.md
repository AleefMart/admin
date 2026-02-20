# 🧪 Testing Currency Conversion on Order List

## Issue Description
When changing country on `/admin/order/list/all`, the Total Amount column doesn't update with the new currency.

## Root Cause Analysis

### Possible Causes:
1. ✅ **View cache** - Already cleared
2. ⚠️ **Browser cache** - May be caching the page
3. ⚠️ **Session not updating** - Session might not be saved before reload
4. ⚠️ **Config cache** - Laravel config might be cached
5. ⚠️ **Order store relationship** - Store might not have currency_code

## Testing Steps

### Step 1: Clear All Caches
```bash
cd admin

# Clear view cache
php artisan view:clear

# Clear config cache
php artisan config:clear

# Clear application cache
php artisan cache:clear

# Clear route cache
php artisan route:clear
```

### Step 2: Verify Session is Working
1. Open browser DevTools (F12)
2. Go to Network tab
3. Change country dropdown
4. Check the AJAX response:
   ```json
   {
     "success": true,
     "session_country": "BD",
     "session_currency": "BDT"
   }
   ```

### Step 3: Hard Refresh Browser
After country change:
- **Windows/Linux:** `Ctrl + Shift + R`
- **Mac:** `Cmd + Shift + R`
- Or clear browser cache completely

### Step 4: Check Session Values
Add this temporarily to `list.blade.php` at the top:
```blade
@php
    dd([
        'selected_country' => session('selected_country'),
        'selected_currency' => session('selected_currency'),
        'first_order_store_currency' => $orders->first()?->store?->currency_code ?? 'N/A'
    ]);
@endphp
```

### Step 5: Verify Store Has Currency
Check if stores have currency_code set:
```sql
SELECT id, name, currency_code FROM stores LIMIT 10;
```

If NULL, update:
```sql
UPDATE stores SET currency_code = 'AED' WHERE currency_code IS NULL AND country_code = 'AE';
UPDATE stores SET currency_code = 'BDT' WHERE currency_code IS NULL AND country_code = 'BD';
UPDATE stores SET currency_code = 'PKR' WHERE currency_code IS NULL AND country_code = 'PK';
UPDATE stores SET currency_code = 'USD' WHERE currency_code IS NULL AND country_code = 'US';
```

## Expected Behavior

### Before Country Change (UAE Selected):
```
Order #1001: د.إ 111
Order #1002: د.إ 250
Order #1003: د.إ 500
```

### After Country Change (Bangladesh Selected):
```
Order #1001: ৳ 9,435 (≈ د.إ 111)
Order #1002: ৳ 21,250 (≈ د.إ 250)
Order #1003: ৳ 42,500 (≈ د.إ 500)
```

## Debugging Code

### Add to list.blade.php (temporary):
```blade
<!-- Debug Info - Remove after testing -->
<div class="alert alert-info">
    <strong>Debug Info:</strong><br>
    Selected Country: {{ session('selected_country', 'N/A') }}<br>
    Selected Currency: {{ session('selected_currency', 'N/A') }}<br>
    First Order Store Currency: {{ $orders->first()?->store?->currency_code ?? 'N/A' }}<br>
    First Order Amount: {{ $orders->first()?->order_amount ?? 'N/A' }}
</div>
```

### Add to format_currency_by_store helper (temporary):
```php
// In app/CentralLogics/helpers.php - format_currency_by_store function
\Log::info('Currency Conversion Debug', [
    'amount' => $value,
    'store_currency' => $storeCurrency,
    'selected_currency' => session('selected_currency'),
    'needs_conversion' => $storeCurrency !== session('selected_currency')
]);
```

## Quick Fix Commands

### Clear Everything:
```bash
# Windows (PowerShell)
cd admin
Remove-Item -Path "storage\framework\views\*.php" -Force
Remove-Item -Path "storage\framework\cache\data\*" -Recurse -Force
Remove-Item -Path "bootstrap\cache\*.php" -Force

# Or use Artisan
php artisan optimize:clear
```

### Restart Services:
```bash
# XAMPP - Restart Apache
# Or restart PHP-FPM if using Nginx
```

## Common Issues & Solutions

### Issue 1: Page doesn't reload after country change
**Solution:** Check JavaScript console for errors
```javascript
// In browser console
localStorage.clear();
sessionStorage.clear();
location.reload(true);
```

### Issue 2: Session not persisting
**Check `.env` file:**
```env
SESSION_DRIVER=file
SESSION_LIFETIME=120
```

**Check session files:**
```bash
ls -la storage/framework/sessions/
```

### Issue 3: Currency shows but doesn't convert
**Check helper function is being called:**
```blade
<!-- Should use {!! !!} not {{ }} -->
{!! \App\CentralLogics\Helpers::format_currency_by_store($order['order_amount'], $order->store) !!}
```

### Issue 4: Store has no currency_code
**Fix in database:**
```sql
-- Check stores without currency
SELECT id, name, country_code, currency_code FROM stores WHERE currency_code IS NULL;

-- Update based on country
UPDATE stores s
JOIN countries c ON s.country_code = c.iso2
SET s.currency_code = c.currency_code
WHERE s.currency_code IS NULL;
```

## Verification Checklist

- [ ] View cache cleared
- [ ] Config cache cleared
- [ ] Application cache cleared
- [ ] Browser cache cleared (hard refresh)
- [ ] Session is working (check AJAX response)
- [ ] Stores have currency_code set
- [ ] Helper function uses `{!! !!}` not `{{ }}`
- [ ] Page reloads after country change
- [ ] No JavaScript errors in console
- [ ] No PHP errors in logs

## Test Scenarios

### Test 1: UAE → Bangladesh
1. Select UAE from dropdown
2. Note order amounts (should be in AED)
3. Select Bangladesh from dropdown
4. Wait for page reload (1.5 seconds)
5. **Expected:** Amounts show in BDT with AED in parentheses

### Test 2: Bangladesh → UAE
1. Select Bangladesh from dropdown
2. Note order amounts (should be in BDT)
3. Select UAE from dropdown
4. Wait for page reload
5. **Expected:** Amounts show in AED only (no conversion note)

### Test 3: Same Currency
1. Select UAE
2. View UAE store orders
3. **Expected:** Shows د.إ 111 (no conversion)

### Test 4: Different Store Currencies
1. Select Bangladesh
2. View orders from both UAE and BD stores
3. **Expected:** 
   - UAE store orders: ৳ 9,435 (≈ د.إ 111)
   - BD store orders: ৳ 111 (no conversion)

## If Still Not Working

### Last Resort - Force Refresh:
```php
// Add to CountryController switchCountry method
session()->save(); // Force save session
sleep(1); // Wait 1 second
return response()->json([...]);
```

### Check Laravel Logs:
```bash
tail -f storage/logs/laravel.log
```

### Enable Query Log:
```php
// Add to list method in OrderController
\DB::enableQueryLog();
// ... your code ...
dd(\DB::getQueryLog());
```

## Success Criteria

✅ Country dropdown changes  
✅ Page reloads automatically  
✅ Session updates with new country/currency  
✅ Order amounts display in new currency  
✅ Conversion format shows: "৳ X,XXX (≈ د.إ XXX)"  
✅ No JavaScript errors  
✅ No PHP errors  

---

**Status:** Testing Required  
**Priority:** High  
**Next Step:** Follow testing steps above
