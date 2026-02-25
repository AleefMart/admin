# Store Country Code Fix

## Issue
Stores were missing `country_code` in the database, causing the country filter to exclude them from API results.

## Solution

### 1. Migration Created
**File:** `database/migrations/2025_02_25_000001_add_country_code_to_stores.php`

**What it does:**
- Adds `country_code` column to `stores` table (VARCHAR(10), nullable, indexed)
- Populates existing stores with country_code from the default country
- Fallback to 'AE' if no default country is set

**To run the migration:**
```bash
php artisan migrate
```

### 2. VendorController Updated

#### Store Creation (Line ~140)
When creating a new store, the country_code is automatically set using this priority:

1. **Session country** - If a country is selected in the admin session
2. **Default country** - From the countries table where `is_default = 1`
3. **Fallback** - 'AE' (United Arab Emirates)

```php
// Set country_code from session or default country
if (session('selected_country') && session('selected_country') !== 'all') {
    $store->country_code = session('selected_country');
} else {
    // Fallback to default country
    $defaultCountry = \App\Models\Country::where('is_default', true)->first();
    $store->country_code = $defaultCountry ? $defaultCountry->iso2 : 'AE';
}
```

#### Store Update (Line ~295)
When updating a store, the country_code is set using this priority:

1. **Request parameter** - If `country_code` is provided in the form
2. **Session country** - If a country is selected in the admin session
3. **Default country** - From the countries table where `is_default = 1`
4. **Fallback** - 'AE' (United Arab Emirates)

```php
// Update country_code with fallback logic
if ($request->has('country_code') && $request->country_code) {
    $store->country_code = $request->country_code;
} elseif (!$store->country_code) {
    // If country_code is not set, try to get from session
    if (session('selected_country') && session('selected_country') !== 'all') {
        $store->country_code = session('selected_country');
    } else {
        // Fallback to default country
        $defaultCountry = \App\Models\Country::where('is_default', true)->first();
        $store->country_code = $defaultCountry ? $defaultCountry->iso2 : 'AE';
    }
}
```

## How It Works

### Country Selection Flow

1. **Admin selects a country** from the navbar dropdown
2. Country code is stored in session: `session('selected_country')`
3. When creating/updating a store, the system uses this country code
4. Store is now associated with the selected country

### Country Filter Service

The `CountryFilterService` filters stores based on:
- Current session country selection
- Store's `country_code` field

**Example:**
```php
// In VendorController list method
->when(\App\Services\CountryFilterService::isFilterActive(), function($query){
    return \App\Services\CountryFilterService::filterStores($query);
})
```

## Testing

### 1. Run Migration
```bash
php artisan migrate
```

### 2. Verify Existing Stores
Check that all existing stores now have a country_code:
```sql
SELECT id, name, country_code FROM stores WHERE country_code IS NULL;
```
Should return 0 rows.

### 3. Create New Store
1. Select a country from the navbar dropdown (e.g., "United Arab Emirates")
2. Go to Stores > Add New Store
3. Fill in the form and save
4. Verify the store has the correct country_code:
```sql
SELECT id, name, country_code FROM stores ORDER BY id DESC LIMIT 1;
```

### 4. Test Country Filter
1. Select "United Arab Emirates" from navbar
2. Go to `/admin/store/list?zone_id=21`
3. Should show only stores with `country_code = 'AE'`
4. Select "All Countries"
5. Should show all stores

### 5. Update Existing Store
1. Edit an existing store
2. If the form has a country selector, select a different country
3. Save and verify the country_code is updated

## Files Modified

1. `database/migrations/2025_02_25_000001_add_country_code_to_stores.php` - New migration
2. `app/Http/Controllers/Admin/VendorController.php` - Updated store() and update() methods

## Database Schema

```sql
ALTER TABLE `stores` 
ADD COLUMN `country_code` VARCHAR(10) NULL AFTER `address`,
ADD INDEX `stores_country_code_index` (`country_code`);
```

## Rollback

If you need to rollback this change:
```bash
php artisan migrate:rollback --step=1
```

This will:
- Remove the `country_code` column from stores table
- Remove the index

## Notes

- The `country_code` field uses ISO 3166-1 alpha-2 codes (e.g., 'AE', 'US', 'GB')
- The field is nullable to allow for gradual migration
- The field is indexed for better query performance
- The Store model already has `country_code` in its `$fillable` array
- The country filter is applied via `CountryFilterService::filterStores()`

## Related Files

- `app/Services/CountryFilterService.php` - Handles country filtering logic
- `app/Models/Store.php` - Store model with country_code field
- `app/Models/Country.php` - Country model with iso2 codes
- `app/Scopes/ZoneScope.php` - Global scope that also filters stores
