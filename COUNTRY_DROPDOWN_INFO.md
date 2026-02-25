# Country Dropdown Information

## Source Table
The navbar country dropdown loads data from the **`countries`** table.

## Route
- **URL:** `/admin/country` (GET)
- **Route Name:** `admin.country.list`
- **Controller:** `App\Http\Controllers\Admin\CountryController@getCountries`

## Query Logic
```php
Country::where('is_active', true)
       ->whereNotNull('currency_code')
       ->whereNotNull('currency_symbol')
       ->whereNotNull('flag_url')
       ->orderBy('name')
       ->get();
```

## Countries Table Structure
```php
protected $fillable = [
    'name',           // Country name (e.g., "United Arab Emirates")
    'iso2',           // 2-letter ISO code (e.g., "AE")
    'iso3',           // 3-letter ISO code (e.g., "ARE")
    'phone_code',     // Phone country code (e.g., "+971")
    'region',         // Region (e.g., "Asia")
    'subregion',      // Subregion (e.g., "Western Asia")
    'status',         // Active/Inactive status
    'currency_code',  // Currency code (e.g., "AED")
    'currency_symbol',// Currency symbol (e.g., "د.إ")
    'flag_url',       // URL to flag image
    'is_active',      // Boolean - whether country is active
    'is_default'      // Boolean - whether this is the default country
];
```

## How It Works

### 1. Navbar Display
In `resources/views/layouts/admin/partials/_header.blade.php`:
```php
$selectedCountryCode = session('selected_country', 'AE');
$selectedCountry = \App\Models\Country::where('iso2', $selectedCountryCode)->first();
```

### 2. Dropdown Loading
In `resources/views/layouts/admin/app.blade.php`:
```javascript
$.ajax({
    url: '{{ route("admin.country.list") }}',
    method: 'GET',
    dataType: 'json',
    success: function(countries) {
        // Populate dropdown with countries
    }
});
```

### 3. Country Selection
When a country is selected:
```javascript
function selectCountry(countryCode, countryName, flagUrl) {
    // Calls switchCountry endpoint
    switchCountry(countryCode, countryName, flagUrl);
}
```

### 4. Session Storage
When country is switched via `CountryController@switchCountry`:
```php
Session::put('selected_country', $country->iso2);        // e.g., "AE"
Session::put('selected_currency', $country->currency_code); // e.g., "AED"
Session::put('selected_country_name', $country->name);   // e.g., "United Arab Emirates"
Session::put('selected_country_flag', $country->flag_url);
Session::put('selected_currency_symbol', $currency->currency_symbol);
```

## Relationship with Stores

When creating/updating a store, the country_code should be set from:

1. **Selected country in session** - `session('selected_country')`
2. **Zone's country** (if zones have country reference)
3. **Default country** - `Country::where('is_default', true)->first()`
4. **Fallback** - 'AE'

## Store Country Code Logic

### Priority Order:
```php
// 1. From session (selected country in navbar)
if (session('selected_country') && session('selected_country') !== 'all') {
    $store->country_code = session('selected_country');
}
// 2. From zone (if zone has country_code field)
elseif ($zone && $zone->country_code) {
    $store->country_code = $zone->country_code;
}
// 3. From default country
else {
    $defaultCountry = Country::where('is_default', true)->first();
    $store->country_code = $defaultCountry ? $defaultCountry->iso2 : 'AE';
}
```

## Country Filter Service

The `CountryFilterService` uses the selected country to filter stores:

```php
// In VendorController list method
->when(\App\Services\CountryFilterService::isFilterActive(), function($query){
    return \App\Services\CountryFilterService::filterStores($query);
})
```

This filters stores where `country_code` matches the selected country's `iso2` code.

## Database Relationships

### Countries Table
- Primary key: `id`
- Unique key: `iso2` (used for country selection)
- Has currency information: `currency_code`, `currency_symbol`

### Stores Table
- Has `country_code` field (VARCHAR(10), indexed)
- References `countries.iso2`
- Used for filtering stores by country

### Zones Table
- Currently does NOT have a direct country reference
- May need to add `country_code` field if zones are country-specific

## Adding Country to Zones (Optional)

If zones should have country references, you would need:

1. **Migration to add country_code to zones:**
```php
Schema::table('zones', function (Blueprint $table) {
    $table->string('country_code', 10)->nullable()->after('name');
    $table->foreign('country_code')->references('iso2')->on('countries');
    $table->index('country_code');
});
```

2. **Update Zone model:**
```php
protected $fillable = [
    // ... existing fields
    'country_code',
];

public function country()
{
    return $this->belongsTo(Country::class, 'country_code', 'iso2');
}
```

3. **Update store creation logic:**
```php
// Get country from zone
if ($zone && $zone->country_code) {
    $store->country_code = $zone->country_code;
}
```

## Testing

### 1. Check Countries Table
```sql
SELECT id, name, iso2, currency_code, is_active, is_default 
FROM countries 
WHERE is_active = 1;
```

### 2. Test Country Dropdown
1. Open admin panel
2. Click on country dropdown in navbar
3. Should show all active countries with flags

### 3. Test Country Selection
1. Select a country from dropdown
2. Check session: `session('selected_country')` should be the iso2 code
3. Create a new store
4. Verify store has the correct country_code

### 4. Test Country Filter
1. Select "United Arab Emirates" (AE)
2. Go to stores list
3. Should only show stores with `country_code = 'AE'`

## Related Files

- `app/Models/Country.php` - Country model
- `app/Http/Controllers/Admin/CountryController.php` - Country controller
- `app/Services/CountryFilterService.php` - Country filtering logic
- `resources/views/layouts/admin/partials/_header.blade.php` - Navbar with country dropdown
- `resources/views/layouts/admin/app.blade.php` - JavaScript for country dropdown
- `routes/admin.php` - Country routes
