# Quick Currency Conversion Reference Card

## 🚀 Quick Start - 3 Steps

### Step 1: In Your Blade View
Replace this:
```blade
{{ \App\CentralLogics\Helpers::format_currency($amount) }}
```

With this:
```blade
{{ \App\CentralLogics\Helpers::format_currency_by_store($amount, $store) }}
```

**Note:** Use regular `{{ }}` not `{!! !!}` - the output is plain text.

### Step 2: Add Conversion Info Banner
At the top of your view:
```blade
@include('components.currency-conversion-info')
```

### Step 3: Add CSS (if not already added)
```blade
@push('css_or_js')
<style>
    .converted-amount { font-weight: 600; color: #000; }
    .original-amount { font-size: 0.85em; color: #6c757d; }
</style>
@endpush
```

## 📝 Common Use Cases

### Use Case 1: Store Wallet Balance
```blade
{{ \App\CentralLogics\Helpers::format_currency_by_store($wallet->total_earning, $store) }}
```
**Output**: `৳ 9,435 (≈ د.إ 111)`

### Use Case 2: Order Amount
```blade
{{ \App\CentralLogics\Helpers::format_currency_by_store($order->order_amount, $order->store) }}
```

### Use Case 3: Item Price
```blade
{{ \App\CentralLogics\Helpers::format_currency_by_store($item->price, $item->store) }}
```

### Use Case 4: Transaction Amount
```blade
{{ \App\CentralLogics\Helpers::format_currency_with_conversion($transaction->amount, $transaction->currency_code) }}
```

### Use Case 5: Dashboard Statistics
```blade
{{ \App\CentralLogics\Helpers::format_currency_with_conversion($totalRevenue, 'AED') }}
```

## 🎯 Blade Directives

### Display with Conversion
```blade
@currency($amount, $storeCurrency)
```

### Show Conversion Rate
```blade
@conversionRate('AED', 'BDT')
```
**Output**: `1 AED = 85.00 BDT`

### Convert Amount
```blade
@convertAmount($amount, 'AED', 'BDT')
```

## 🔍 Service Methods

### Convert Amount
```php
use App\Services\CurrencyConversionService;

$converted = CurrencyConversionService::convert(100, 'AED', 'BDT');
// Returns: 8500
```

### Display with Formatting
```php
$display = CurrencyConversionService::displayAmount(100, 'AED', true);
// Returns: "৳ 8,500 (≈ د.إ 100)"
```

### Check if Conversion Needed
```php
if (CurrencyConversionService::needsConversion('AED')) {
    // Show conversion info
}
```

## ⚠️ Important Notes

### Use `{{ }}` for Plain Text Output
```blade
{{-- ✅ Correct - Plain text output --}}
{{ \App\CentralLogics\Helpers::format_currency_by_store($amount, $store) }}

{{-- ❌ Don't use {!! !!} - Not needed anymore --}}
{!! \App\CentralLogics\Helpers::format_currency_by_store($amount, $store) !!}
```

### Always Pass Store Object
```blade
{{-- ❌ Wrong - No store context --}}
{{ \App\CentralLogics\Helpers::format_currency($amount) }}

{{-- ✅ Correct - With store for conversion --}}
{{ \App\CentralLogics\Helpers::format_currency_by_store($amount, $store) }}
```

## 📊 Exchange Rates Quick Reference

| From | To | Rate | Example |
|------|-----|------|---------|
| AED | BDT | 85.00 | 100 AED = 8,500 BDT |
| AED | PKR | 170.00 | 100 AED = 17,000 PKR |
| AED | USD | 3.67 | 100 AED = 27.25 USD |
| BDT | AED | 0.0118 | 8,500 BDT = 100 AED |
| PKR | AED | 0.0059 | 17,000 PKR = 100 AED |

## 🧪 Quick Test

1. Go to: `http://localhost:8000/admin/store/view/28`
2. Select "Bangladesh" from country dropdown
3. Check if amounts show: `৳ X,XXX (≈ د.إ XXX)`
4. Select "UAE" from dropdown
5. Check if amounts show: `د.إ XXX (≈ ৳ X,XXX)`

## 🔧 Quick Fixes

### Fix Store Currencies
```bash
C:\xampp\php\php artisan stores:fix-currency
```

### Update Exchange Rate
```bash
C:\xampp\php\php artisan tinker
>>> $c = App\Models\Currency::where('currency_code', 'BDT')->first();
>>> $c->exchange_rate = 86.00;
>>> $c->save();
```

### Clear Cache
```bash
C:\xampp\php\php artisan cache:clear
C:\xampp\php\php artisan view:clear
```

## 📁 Files to Update

Priority order:
1. ✅ `admin-views/vendor/view/index.blade.php` (DONE)
2. `admin-views/order/list.blade.php`
3. `admin-views/order/order-view.blade.php`
4. `admin-views/dashboard.blade.php`
5. `admin-views/transaction/list.blade.php`

## 💡 Pro Tips

1. **Always test with different countries** - BD ↔ AE ↔ US
2. **Use the conversion info banner** - Shows active conversion
3. **Keep exchange rates updated** - For accurate conversions
4. **Show both amounts** - Users appreciate seeing original
5. **Style consistently** - Use provided CSS classes

## 📞 Quick Help

**Not converting?**
- Check: Using `{{ }}` not `{!! !!}`
- Check: Store has `currency_code` set
- Check: Exchange rates in database
- Run: `php artisan view:clear`

**Wrong rate?**
- Check: `currencies` table exchange rates
- Update: Via tinker or SQL

**No store currency?**
- Run: `php artisan stores:fix-currency`

---

**Remember**: The system automatically handles conversion. Just use the helper functions with regular `{{ }}` and it works!
