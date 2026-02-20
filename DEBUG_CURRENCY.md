# Currency Debug Guide

## Issue
Currency not changing when selecting country and viewing `/admin/order/list/all`

## Debugging Steps

### 1. Check Session Values
Add this to the top of `admin/resources/views/admin-views/order/list.blade.php`:

```php
@php
    dd([
        'selected_country' => session('selected_country'),
        'selected_currency' => session('selected_currency'),
        'config_currency' => config('currency'),
        'config_currency_symbol' => config('currency_symbol'),
    ]);
@endphp
```

### 2. Check Helper Function
Add this to test the helper directly:

```php
@php
    $testAmount = 100;
    $formatted = \App\CentralLogics\Helpers::format_currency($testAmount);
    $symbol = \App\CentralLogics\Helpers::currency_symbol();
    dd([
        'formatted' => $formatted,
        'symbol' => $symbol,
        'session_currency' => session('selected_currency'),
    ]);
@endphp
```

### 3. Clear All Caches
Run these commands:

```bash
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear
```

### 4. Check Browser Cache
- Hard refresh the page (Ctrl+Shift+R or Cmd+Shift+R)
- Clear browser cache
- Try in incognito/private mode

### 5. Verify Country Selection
Check if the country selector is actually calling the switch endpoint:
- Open browser DevTools (F12)
- Go to Network tab
- Select a country
- Look for a POST request to `/admin/country/switch`
- Check the response

### 6. Check Config Cache
The issue might be that `Config::set()` is caching values. Try this fix:

In `admin/app/CentralLogics/helpers.php`, modify `currency_symbol()`:

```php
public static function currency_symbol()
{
    // ALWAYS check session first, don't use config cache if session exists
    $selectedCurrency = session('selected_currency');
    if ($selectedCurrency) {
        $currency = Currency::where('currency_code', $selectedCurrency)->first();
        if ($currency) {
            $currentLocale = app()->getLocale();
            if ($currentLocale === 'en' && $currency->currency_symbol && preg_match('/[\x{0600}-\x{06FF}]/u', $currency->currency_symbol)) {
                return $selectedCurrency;
            }
            return $currency->currency_symbol;
        }
    }

    // Only use config cache if no session currency
    // ... rest of the code
}
```

### 7. Test with Direct Session Set
Add this to test if session works:

```php
// In your browser console or add to blade file temporarily
Session::put('selected_currency', 'BDT');
Session::save();
```

Then refresh and check if currency changes.

## Common Issues

### Issue 1: Config Cache Persists
**Symptom:** Currency doesn't change even after selecting country
**Solution:** Clear config cache with `php artisan config:clear`

### Issue 2: Session Not Persisting
**Symptom:** Session values are null
**Solution:** Check session driver in `.env` file, ensure it's set to `file` or `database`

### Issue 3: Page Cached
**Symptom:** Changes don't appear
**Solution:** Clear view cache with `php artisan view:clear`

### Issue 4: Browser Cache
**Symptom:** Old values still showing
**Solution:** Hard refresh or use incognito mode

## Expected Behavior

1. Select "Bangladesh" from country dropdown
2. Page reloads
3. Session should have:
   - `selected_country` = 'BD'
   - `selected_currency` = 'BDT'
4. Order list should show amounts in BDT
5. Currency symbol should be '৳' or 'BDT'

## Quick Test

Add this to the order list view temporarily:

```php
<div class="alert alert-info">
    <strong>Debug Info:</strong><br>
    Selected Country: {{ session('selected_country', 'NOT SET') }}<br>
    Selected Currency: {{ session('selected_currency', 'NOT SET') }}<br>
    Test Format: {!! \App\CentralLogics\Helpers::format_currency(100) !!}<br>
    Currency Symbol: {{ \App\CentralLogics\Helpers::currency_symbol() }}
</div>
```

This will show you exactly what's being used.
