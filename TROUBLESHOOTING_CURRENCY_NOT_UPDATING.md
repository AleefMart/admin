# 🔧 Troubleshooting: Currency Not Updating on Country Change

## Problem
When changing country on `/admin/order/list/all`, the Total Amount column doesn't update to show the new currency.

---

## ✅ Solution Steps (Follow in Order)

### Step 1: Clear ALL Laravel Caches
```bash
cd admin

# Clear view cache
C:\xampp\php\php artisan view:clear

# Clear config cache  
C:\xampp\php\php artisan config:clear

# Clear application cache
C:\xampp\php\php artisan cache:clear

# Clear route cache
C:\xampp\php\php artisan route:clear

# Or clear everything at once
C:\xampp\php\php artisan optimize:clear
```

**Status:** ✅ **COMPLETED** - All caches have been cleared

---

### Step 2: Clear Browser Cache
The browser may be caching the old page.

**Method 1: Hard Refresh**
- Windows/Linux: `Ctrl + Shift + R`
- Mac: `Cmd + Shift + R`

**Method 2: Clear Browser Cache**
1. Open DevTools (F12)
2. Right-click the refresh button
3. Select "Empty Cache and Hard Reload"

**Method 3: Incognito/Private Window**
- Open a new incognito/private window
- Test the currency change there

---

### Step 3: Verify Session is Updating

1. **Open Browser DevTools** (F12)
2. **Go to Network tab**
3. **Change country dropdown**
4. **Find the AJAX request** to `/admin/country/switch`
5. **Check the response:**

```json
{
  "success": true,
  "message": "Country switched successfully",
  "session_country": "BD",
  "session_currency": "BDT"
}
```

If you see this, the session IS updating correctly.

---

### Step 4: Wait for Page Reload
After changing country:
- ⏱️ **Wait 1.5 seconds** for automatic page reload
- Don't click anything during this time
- The page should reload automatically
- After reload, currency should update

---

### Step 5: Check Store Currency Data

Some stores might not have `currency_code` set. Check database:

```sql
-- Check if stores have currency_code
SELECT id, name, country_code, currency_code 
FROM stores 
LIMIT 20;
```

**If currency_code is NULL, update it:**

```sql
-- Update UAE stores
UPDATE stores 
SET currency_code = 'AED' 
WHERE (country_code = 'AE' OR country_code = 'UAE') 
AND currency_code IS NULL;

-- Update Bangladesh stores
UPDATE stores 
SET currency_code = 'BDT' 
WHERE (country_code = 'BD' OR country_code = 'BGD') 
AND currency_code IS NULL;

-- Update Pakistan stores
UPDATE stores 
SET currency_code = 'PKR' 
WHERE (country_code = 'PK' OR country_code = 'PAK') 
AND currency_code IS NULL;

-- Update USA stores
UPDATE stores 
SET currency_code = 'USD' 
WHERE (country_code = 'US' OR country_code = 'USA') 
AND currency_code IS NULL;

-- Or update all at once using countries table
UPDATE stores s
INNER JOIN countries c ON s.country_code = c.iso2
SET s.currency_code = c.currency_code
WHERE s.currency_code IS NULL;
```

---

### Step 6: Verify Helper Function Syntax

Check that the view uses `{!! !!}` not `{{ }}`:

**✅ Correct:**
```blade
{!! \App\CentralLogics\Helpers::format_currency_by_store($order['order_amount'], $order->store) !!}
```

**❌ Wrong:**
```blade
{{ \App\CentralLogics\Helpers::format_currency_by_store($order['order_amount'], $order->store) }}
```

The `{!! !!}` syntax is needed to render HTML (the conversion note in parentheses).

---

## 🧪 Testing Procedure

### Test 1: Basic Currency Change
1. Go to `/admin/order/list/all`
2. Note current currency (e.g., AED)
3. Change country to Bangladesh
4. **Wait 1.5 seconds** for reload
5. **Expected:** Amounts show as "৳ X,XXX (≈ د.إ XXX)"

### Test 2: Reverse Change
1. With Bangladesh selected
2. Change back to UAE
3. Wait for reload
4. **Expected:** Amounts show as "د.إ XXX" (no conversion note)

### Test 3: Check Console
1. Open DevTools (F12)
2. Go to Console tab
3. Change country
4. **Look for:**
   - "Switching to country: BD Bangladesh"
   - "Switch response: {success: true...}"
   - "Reloading page..."
5. **Should NOT see:** Any red error messages

---

## 🐛 Common Issues & Fixes

### Issue 1: "Page doesn't reload"
**Symptoms:** Country changes but page stays the same

**Fix:**
```javascript
// Check JavaScript console for errors
// If you see errors, there might be a JS conflict

// Manually reload:
location.reload(true);
```

### Issue 2: "Session not persisting"
**Symptoms:** Session values reset after reload

**Check `.env` file:**
```env
SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
```

**Check session directory:**
```bash
# Should have files
ls storage/framework/sessions/
```

**Fix permissions (if needed):**
```bash
chmod -R 775 storage/framework/sessions
```

### Issue 3: "Currency shows but doesn't convert"
**Symptoms:** Shows "د.إ 111" instead of "৳ 9,435 (≈ د.إ 111)"

**Possible causes:**
1. Store has no currency_code → Run SQL update above
2. Exchange rate is 1.0 → Check currencies table
3. Helper function not called → Check blade syntax

**Check exchange rates:**
```sql
SELECT currency_code, exchange_rate 
FROM currencies 
WHERE currency_code IN ('AED', 'BDT', 'PKR', 'USD');
```

**Should show:**
- AED: 1.0000
- BDT: 33.20 (or similar)
- PKR: 76.50 (or similar)
- USD: 0.2722 (or similar)

### Issue 4: "Shows old currency after reload"
**Symptoms:** Page reloads but still shows old currency

**Fix:**
1. Clear browser cache completely
2. Close and reopen browser
3. Try incognito window
4. Check if session is actually updating (Step 3 above)

---

## 📊 Debug Information

### Add Temporary Debug Display

Add this to the top of `list.blade.php` (after `@section('content')`):

```blade
<!-- TEMPORARY DEBUG - REMOVE AFTER TESTING -->
<div class="alert alert-warning">
    <strong>🔍 Debug Info:</strong><br>
    Session Country: <code>{{ session('selected_country', 'NOT SET') }}</code><br>
    Session Currency: <code>{{ session('selected_currency', 'NOT SET') }}</code><br>
    @if($orders->first())
        First Order Store Currency: <code>{{ $orders->first()->store->currency_code ?? 'NULL' }}</code><br>
        First Order Amount: <code>{{ $orders->first()->order_amount }}</code><br>
        Formatted: {!! \App\CentralLogics\Helpers::format_currency_by_store($orders->first()->order_amount, $orders->first()->store) !!}
    @endif
</div>
```

This will show you exactly what values are being used.

---

## ✅ Verification Checklist

After following all steps:

- [ ] All Laravel caches cleared
- [ ] Browser cache cleared (hard refresh done)
- [ ] Session updates confirmed (checked AJAX response)
- [ ] Page reloads automatically after country change
- [ ] Stores have currency_code set in database
- [ ] Exchange rates are correct in currencies table
- [ ] Helper function uses `{!! !!}` syntax
- [ ] No JavaScript errors in console
- [ ] No PHP errors in logs
- [ ] Currency converts correctly when country changes

---

## 🎯 Expected Results

### When Viewing UAE Store Orders from Bangladesh:
```
Order #1001: ৳ 9,435 (≈ د.إ 111)
Order #1002: ৳ 21,250 (≈ د.إ 250)
Order #1003: ৳ 42,500 (≈ د.إ 500)
```

### When Viewing UAE Store Orders from UAE:
```
Order #1001: د.إ 111
Order #1002: د.إ 250
Order #1003: د.إ 500
```

### When Viewing Bangladesh Store Orders from Bangladesh:
```
Order #1001: ৳ 111
Order #1002: ৳ 250
Order #1003: ৳ 500
```

---

## 🚨 If Still Not Working

### Last Resort Options:

1. **Restart Web Server:**
   ```bash
   # XAMPP: Stop and start Apache
   # Or restart PHP-FPM
   sudo service php8.1-fpm restart
   ```

2. **Check Laravel Logs:**
   ```bash
   tail -f storage/logs/laravel.log
   ```
   Look for any errors when changing country

3. **Force Session Save:**
   Edit `CountryController.php` switchCountry method, add delay:
   ```php
   Session::save();
   sleep(1); // Wait 1 second
   return response()->json([...]);
   ```

4. **Increase Reload Delay:**
   Edit `app.blade.php`, change:
   ```javascript
   setTimeout(function() {
       location.reload();
   }, 1500); // Change to 2500 or 3000
   ```

---

## 📞 Need Help?

If currency still doesn't update after following ALL steps:

1. Check the debug info display (added in Step 📊)
2. Take screenshot of:
   - The debug info
   - Browser console (F12 → Console tab)
   - Network tab showing the AJAX request/response
3. Check `storage/logs/laravel.log` for errors

---

**Status:** ✅ All caches cleared, ready for testing  
**Next Step:** Follow testing procedure above  
**Priority:** High
