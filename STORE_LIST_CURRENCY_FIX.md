# Store List Dashboard Currency Conversion Fix

## Problem
On the Store List page (`/admin/store/list`), the summary statistics showed:
- **Commission Earned**: AED 4,704 (fixed amount, didn't change with country selection)
- **Total Store Withdraws**: Fixed amount in AED

When switching countries (e.g., UAE → Bangladesh), these amounts didn't convert to the selected currency.

## Root Cause
The view was using simple database aggregations:
```php
// Old code - no currency conversion
$comission_earned = \App\Models\AdminWallet::sum('total_commission_earning');
$store_withdraws = \App\Models\WithdrawRequest::where(['approved'=>1])->sum('amount');
```

This summed all amounts regardless of their original currency, treating them as if they were all in the same currency.

## Solution Implemented

### 1. Commission Earned Calculation
Changed from using `AdminWallet` (which doesn't track currency) to calculating from `OrderTransaction` records:

```php
// Get all order transactions with store information
$orderTransactions = \App\Models\OrderTransaction::with('order.store')
    ->where('module_id', Config::get('module.current_module_id'))
    ->notRefunded()
    ->get();

$comission_earned = 0;
$conversionService = app(\App\Services\CurrencyConversionService::class);

// Convert each transaction's commission to selected currency
foreach ($orderTransactions as $transaction) {
    $originalCurrency = $transaction->order?->store?->currency_code ?? 'AED';
    $amount = $transaction->admin_commission ?? 0;
    
    if ($originalCurrency === $selectedCurrency) {
        $comission_earned += $amount;
    } else {
        $converted = $conversionService->convert($amount, $originalCurrency, $selectedCurrency);
        $comission_earned += $converted;
    }
}
```

### 2. Store Withdraws Calculation
Updated to convert each withdrawal based on the vendor's store currency:

```php
// Get all withdraw requests with vendor/store information
$withdrawRequests = \App\Models\WithdrawRequest::with('vendor.stores')
    ->where(['approved'=>1])
    ->get();

$store_withdraws = 0;

// Convert each withdrawal to selected currency
foreach ($withdrawRequests as $withdraw) {
    $store = $withdraw->vendor?->stores?->first();
    $originalCurrency = $store?->currency_code ?? 'AED';
    $amount = $withdraw->amount ?? 0;
    
    if ($originalCurrency === $selectedCurrency) {
        $store_withdraws += $amount;
    } else {
        $converted = $conversionService->convert($amount, $originalCurrency, $selectedCurrency);
        $store_withdraws += $converted;
    }
}
```

### 3. Added Currency Indicator
Added a badge in the page header showing the current viewing currency:

```php
@if ($selectedCountry !== 'all')
    <span class="badge badge-soft-info ml-2">
        {{translate('Viewing in')}}: {{ $selectedCurrency }}
    </span>
@endif
```

## How It Works

1. **Get Selected Currency**: Retrieves from session (`selected_currency`)
2. **Fetch Records**: Gets all order transactions or withdraw requests with store relationships
3. **Individual Conversion**: For each record:
   - Gets the original currency from the store
   - Converts amount to selected currency using `CurrencyConversionService`
   - Adds to running total
4. **Display**: Shows the total in the selected currency

## Example

### Before Fix:
- **UAE Country**: Commission Earned: AED 4,704
- **Switch to BD**: Commission Earned: AED 4,704 ❌ (wrong - no conversion)

### After Fix:
- **UAE Country**: Commission Earned: د.إ 4,704
- **Switch to BD**: Commission Earned: ৳ 156,173 ✓ (correct - 4,704 × 33.20 = 156,172.80)

## Exchange Rate Used
- 1 AED = 33.20 BDT (real-time rate from ExchangeRate-API)
- Rates update automatically every 6 hours

## Performance Considerations

### Before:
- Simple SUM query: `SELECT SUM(total_commission_earning) FROM admin_wallets`
- Very fast but incorrect for multi-currency

### After:
- Fetches all records with relationships
- Loops through to convert each amount
- Slightly slower but accurate

### Optimization Options (if needed):
1. **Caching**: Cache converted totals for 5-10 minutes
2. **Database View**: Create a materialized view with pre-converted amounts
3. **Background Job**: Calculate totals in background and cache results

## Testing

1. Visit: `http://localhost:8000/admin/store/list`
2. Note the "Commission Earned" amount in UAE (e.g., AED 4,704)
3. Switch to Bangladesh country from header
4. Verify amount converts (e.g., ৳ 156,173)
5. Calculate: 4,704 × 33.20 = 156,172.80 ✓

## Files Modified
- `admin/resources/views/admin-views/vendor/list.blade.php`

## Dependencies
- `CurrencyConversionService` (already implemented)
- `OrderTransaction` model with `order.store` relationship
- `WithdrawRequest` model with `vendor.stores` relationship
- Exchange rates in `currency_pricing_rules` table

## Related Fixes
- Transaction Report Currency Fix (see `TRANSACTION_REPORT_CURRENCY_FIX.md`)
- Store View Currency Conversion (see `CURRENCY_CONVERSION_GUIDE.md`)

## Notes
- This approach calculates totals on-the-fly for accuracy
- If performance becomes an issue, consider implementing caching
- The conversion uses real-time exchange rates updated every 6 hours
- All amounts are converted individually before summing to ensure accuracy
