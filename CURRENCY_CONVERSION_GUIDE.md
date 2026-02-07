# Currency Conversion System - Complete Guide

## Overview

The currency conversion system automatically converts amounts between currencies based on the selected country. When viewing data from a different country, amounts are converted and displayed in the selected country's currency.

## Example Scenarios

### Scenario 1: UAE Store viewed from Bangladesh
- **Store Location**: UAE (currency: AED)
- **Selected Country**: Bangladesh (currency: BDT)
- **Store Amount**: 111 AED
- **Display**: **9,435 BDT** *(≈ 111 AED)*

### Scenario 2: Bangladesh Store viewed from UAE
- **Store Location**: Bangladesh (currency: BDT)
- **Selected Country**: UAE (currency: AED)
- **Store Amount**: 8,500 BDT
- **Display**: **100 AED** *(≈ 8,500 BDT)*

### Scenario 3: Same Currency (No Conversion)
- **Store Location**: UAE (currency: AED)
- **Selected Country**: UAE (currency: AED)
- **Store Amount**: 111 AED
- **Display**: **111 AED** *(no conversion needed)*

## How It Works

### Exchange Rates
Exchange rates are stored in the `currencies` table:
- Base currency: **AED** (rate = 1.0000)
- BDT rate: **85.0000** (1 AED = 85 BDT)
- USD rate: **3.6700** (1 AED = 0.27 USD)
- PKR rate: **170.0000** (1 AED = 46.3 PKR)

### Conversion Formula
```
Converted Amount = (Original Amount / From Rate) * To Rate
```

Example: Convert 111 AED to BDT
```
Base Amount = 111 / 1.0 = 111
BDT Amount = 111 * 85.0 = 9,435 BDT
```

## Usage in Code

### Method 1: Using Helper Function (Recommended)

```php
// In Controller or View
{!! \App\CentralLogics\Helpers::format_currency_by_store($amount, $store) !!}
```

This automatically:
1. Detects store's currency
2. Converts to selected country's currency
3. Shows both amounts: "9,435 BDT (≈ 111 AED)"

### Method 2: Using Service Directly

```php
use App\Services\CurrencyConversionService;

// Convert amount
$converted = CurrencyConversionService::convert(111, 'AED', 'BDT');
// Result: 9435

// Display with formatting
$display = CurrencyConversionService::displayAmount(111, 'AED', true);
// Result: "9,435 BDT (≈ 111 AED)"

// Format without original
$display = CurrencyConversionService::displayAmount(111, 'AED', false);
// Result: "9,435 BDT"
```

### Method 3: Using Blade Directives

```blade
{{-- Display with conversion --}}
@currency($amount, $storeCurrency)

{{-- Convert between specific currencies --}}
@convertAmount($amount, 'AED', 'BDT')

{{-- Show conversion rate --}}
@conversionRate('AED', 'BDT')
{{-- Output: "1 AED = 85.00 BDT" --}}
```

### Method 4: Using New Helper Function

```php
// Simple conversion with display
{!! \App\CentralLogics\Helpers::format_currency_with_conversion($amount, 'AED') !!}
```

## Implementation in Views

### Store View Example

**Before (No Conversion):**
```blade
<h4>{{ \App\CentralLogics\Helpers::format_currency($wallet->total_earning) }}</h4>
```

**After (With Conversion):**
```blade
<h4>{!! \App\CentralLogics\Helpers::format_currency_by_store($wallet->total_earning, $store) !!}</h4>
```

### Order List Example

**Before:**
```blade
<td>{{ \App\CentralLogics\Helpers::format_currency($order->order_amount) }}</td>
```

**After:**
```blade
<td>{!! \App\CentralLogics\Helpers::format_currency_by_store($order->order_amount, $order->store) !!}</td>
```

### Dashboard Statistics Example

```blade
<div class="card">
    <div class="card-body">
        <h3>{!! \App\CentralLogics\Helpers::format_currency_with_conversion($totalRevenue, 'AED') !!}</h3>
        <p>Total Revenue</p>
        <small class="text-muted">@conversionRate('AED')</small>
    </div>
</div>
```

## Add Conversion Info Banner

Add this at the top of your views to show conversion information:

```blade
@include('components.currency-conversion-info')
```

This displays:
- Selected country flag and name
- Currency being used
- Note about automatic conversion

## Service Methods Reference

### CurrencyConversionService

#### `convert($amount, $fromCurrency, $toCurrency = null)`
Convert amount between currencies.
```php
$bdtAmount = CurrencyConversionService::convert(100, 'AED', 'BDT');
// Returns: 8500
```

#### `displayAmount($amount, $storeCurrency, $showBoth = true)`
Format and display amount with conversion.
```php
$display = CurrencyConversionService::displayAmount(100, 'AED', true);
// Returns: "8,500 BDT (≈ 100 AED)"
```

#### `formatAmount($amount, $currencyCode)`
Format amount with currency symbol.
```php
$formatted = CurrencyConversionService::formatAmount(100, 'BDT');
// Returns: "৳ 100"
```

#### `getConversionRateDisplay($fromCurrency, $toCurrency = null)`
Get conversion rate as string.
```php
$rate = CurrencyConversionService::getConversionRateDisplay('AED', 'BDT');
// Returns: "1 AED = 85.00 BDT"
```

#### `needsConversion($originalCurrency)`
Check if conversion is needed.
```php
if (CurrencyConversionService::needsConversion('AED')) {
    // Show conversion info
}
```

#### `getSelectedCurrency()`
Get selected currency model.
```php
$currency = CurrencyConversionService::getSelectedCurrency();
// Returns: Currency model
```

## Views to Update

Update these views to show converted amounts:

### High Priority:
1. ✅ **Store View** - `admin-views/vendor/view/index.blade.php`
2. **Order List** - `admin-views/order/list.blade.php`
3. **Order Details** - `admin-views/order/order-view.blade.php`
4. **Dashboard** - `admin-views/dashboard.blade.php`
5. **Transaction List** - `admin-views/transaction/list.blade.php`

### Medium Priority:
6. **Item List** - `admin-views/item/list.blade.php`
7. **Store List** - `admin-views/vendor/list.blade.php`
8. **Reports** - All report views
9. **Wallet Transactions** - `admin-views/wallet/list.blade.php`
10. **Disbursements** - `admin-views/disbursement/list.blade.php`

## Testing

### Test Case 1: UAE to Bangladesh Conversion
1. Create a store in UAE with amount: 100 AED
2. Select Bangladesh from country dropdown
3. Expected: Display shows "8,500 BDT (≈ 100 AED)"

### Test Case 2: Bangladesh to UAE Conversion
1. Create a store in Bangladesh with amount: 8,500 BDT
2. Select UAE from country dropdown
3. Expected: Display shows "100 AED (≈ 8,500 BDT)"

### Test Case 3: Same Currency (No Conversion)
1. Create a store in UAE with amount: 100 AED
2. Select UAE from country dropdown
3. Expected: Display shows "100 AED" (no conversion note)

### Test Case 4: All Countries View
1. Select "All Countries" from dropdown
2. Expected: Each store shows in its own currency (no conversion)

## Updating Exchange Rates

Exchange rates are stored in the `currencies` table. To update:

```sql
-- Update BDT exchange rate
UPDATE currencies SET exchange_rate = 85.50 WHERE currency_code = 'BDT';

-- Update USD exchange rate
UPDATE currencies SET exchange_rate = 3.67 WHERE currency_code = 'USD';
```

Or via Artisan:
```bash
C:\xampp\php\php artisan tinker
>>> $currency = App\Models\Currency::where('currency_code', 'BDT')->first();
>>> $currency->exchange_rate = 85.50;
>>> $currency->save();
```

## Styling

The conversion display uses these CSS classes:

```css
.converted-amount {
    font-weight: 600;
    color: #000;
}

.original-amount {
    font-size: 0.85em;
    color: #6c757d;
    font-weight: normal;
}
```

Add to your CSS file for better styling.

## Common Issues

### Issue: Conversion not showing
**Solution**: Make sure you're using `{!! !!}` instead of `{{ }}` to render HTML:
```blade
{{-- Wrong --}}
{{ \App\CentralLogics\Helpers::format_currency_by_store($amount, $store) }}

{{-- Correct --}}
{!! \App\CentralLogics\Helpers::format_currency_by_store($amount, $store) !!}
```

### Issue: Wrong conversion rate
**Solution**: Check exchange rates in currencies table:
```sql
SELECT currency_code, exchange_rate FROM currencies;
```

### Issue: Store currency not set
**Solution**: Run the fix command:
```bash
C:\xampp\php\php artisan stores:fix-currency
```

## Best Practices

1. **Always use helper functions** - Don't manually format currencies
2. **Use `{!! !!}` for HTML output** - Allows showing conversion notes
3. **Show conversion info** - Include the currency-conversion-info component
4. **Keep exchange rates updated** - Update rates regularly for accuracy
5. **Test with different countries** - Ensure conversion works both ways

## Summary

The currency conversion system provides:
- ✅ Automatic conversion based on selected country
- ✅ Display of both converted and original amounts
- ✅ Support for 42 currencies (35 fiat + 7 crypto)
- ✅ Easy-to-use helper functions and Blade directives
- ✅ Visual indicators for active conversions
- ✅ Accurate exchange rate calculations

Simply replace your existing currency formatting with the new helper functions, and conversion will work automatically!
