# POS Currency Symbol Fix

## Issue
When selecting a country in the POS Delivery Information (Home Delivery) section, the currency symbol was not updating dynamically. The Subtotal (TAX Included) and delivery fee were showing hardcoded currency symbols instead of the selected country's currency.

## Root Cause
The `format_currency()` and `currency_symbol()` helper functions were not checking the session for the selected currency. They were only using the default system currency from BusinessSettings, ignoring the country selection made by the user.

## Solution
Updated the currency helper functions to prioritize the session's selected currency over the default system currency.

## Files Modified

### 1. Core Helper Functions
- `admin/app/CentralLogics/helpers.php`
  - Updated `format_currency()` to check `session('selected_currency')` first before falling back to default
  - Updated `currency_symbol()` to check `session('selected_currency')` first before falling back to default
  - This ensures all currency displays respect the user's country selection

### 2. Admin POS Views
- `admin/resources/views/admin-views/pos/_cart.blade.php`
  - Changed hardcoded currency display to use `format_currency()` helper
  - Line: Delivery fee display now uses `\App\CentralLogics\Helpers::format_currency()`

- `admin/resources/views/admin-views/pos/index.blade.php`
  - Updated JavaScript to make AJAX call to format currency dynamically
  - Added currency formatting for delivery fee updates in both success and error callbacks

### 3. Vendor POS Views
- `admin/resources/views/vendor-views/pos/_cart.blade.php`
  - Changed hardcoded currency display to use `format_currency()` helper
  
- `admin/resources/views/vendor-views/pos/index.blade.php`
  - Updated JavaScript to make AJAX call to format currency dynamically
  - Added currency formatting for delivery fee updates in both success and error callbacks

### 4. Controllers
- `admin/app/Http/Controllers/Admin/POSController.php`
  - Added new method: `format_currency(Request $request)`
  - Returns formatted currency with proper symbol based on session

- `admin/app/Http/Controllers/Vendor/POSController.php`
  - Added new method: `format_currency(Request $request)`
  - Returns formatted currency with proper symbol based on session

### 5. Routes
- `admin/routes/admin.php`
  - Added route: `Route::get('format-currency', 'POSController@format_currency')->name('format-currency');`

- `admin/routes/vendor.php`
  - Added route: `Route::get('format-currency', 'POSController@format_currency')->name('format-currency');`

## How It Works

1. When a user selects a country from the header dropdown, the `switchCountry()` method stores the country's currency in the session:
   - `Session::put('selected_currency', $country->currency_code);`

2. The page reloads to apply the country-specific data

3. All currency formatting now follows this priority:
   - First: Check if `session('selected_currency')` exists → use it
   - Second: Fall back to default system currency from BusinessSettings

4. For dynamic updates (like delivery fee calculation):
   - JavaScript makes an AJAX call to the new `format-currency` endpoint
   - The endpoint uses `Helpers::format_currency()` which respects the session
   - The formatted amount with correct currency symbol is returned and displayed

## Testing
1. Go to `/admin/pos` or vendor POS page
2. Select a country from the header dropdown (e.g., Bangladesh)
3. Page will reload
4. Verify that all amounts show with the correct currency symbol (e.g., BDT for Bangladesh)
5. Click on the delivery address edit icon
6. Select a location on the map
7. Verify that the delivery fee displays with the correct currency symbol
8. Switch to a different country and verify currency updates throughout the page

## Key Changes Summary
- **Before**: Currency always showed default system currency (AED)
- **After**: Currency respects user's selected country from the header dropdown
- **Impact**: All POS pages, order views, and reports now display amounts in the selected country's currency
