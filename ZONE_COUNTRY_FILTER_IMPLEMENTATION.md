# Zone Country Filter Implementation

## Overview
This implementation ensures that when a country is selected in the admin panel, only zones belonging to that country are displayed in the zone filter dropdown across all store-related pages.

## Changes Made

### 1. Zone Controller Enhancement
**File:** `app/Http/Controllers/Admin/Zone/ZoneController.php`

Added a new method `getZonesByCountry()` to fetch zones filtered by country code via AJAX:

```php
public function getZonesByCountry(Request $request): JsonResponse
{
    $countryCode = $request->input('country_code', 'all');
    
    $zones = $this->zoneRepo->getListWhere(
        orderBy: ['column' => 'name', 'direction' => 'asc']
    );

    // Apply country filter if not 'all'
    if ($countryCode && $countryCode !== 'all') {
        $zones = $zones->filter(function($zone) use ($countryCode) {
            return $zone->countryRelation && $zone->countryRelation->iso2 === $countryCode;
        });
    }

    $formattedZones = $zones->map(function($zone) {
        return [
            'id' => $zone->id,
            'name' => $zone->name,
            'display_name' => $zone->display_name ?? $zone->name,
        ];
    })->values();

    return response()->json([
        'success' => true,
        'zones' => $formattedZones
    ]);
}
```

### 2. Route Addition
**File:** `routes/admin/routes.php`

Added a new route for the AJAX endpoint:

```php
Route::get('zone/get-by-country', [ZoneController::class, 'getZonesByCountry'])->name('zone.get-by-country');
```

### 3. JavaScript Enhancement
**File:** `resources/views/admin-views/vendor/list.blade.php`

Added JavaScript to listen for country changes and dynamically update the zone dropdown:

```javascript
// Listen for country change event
$(document).on('countryChanged', function(e, countryCode) {
    updateZoneDropdown(countryCode);
});

// Function to update zone dropdown based on selected country
function updateZoneDropdown(countryCode) {
    const zoneSelect = $('select[name="zone_id"]');
    
    if (!zoneSelect.length) {
        return; // Zone dropdown doesn't exist on this page
    }

    const currentZoneId = zoneSelect.val();
    
    // Show loading state
    zoneSelect.prop('disabled', true);
    
    $.ajax({
        url: '{{ route('admin.zone.get-by-country') }}',
        type: 'GET',
        data: { country_code: countryCode },
        success: function(response) {
            if (response.success) {
                // Clear existing options except "All Zones"
                zoneSelect.find('option:not(:first)').remove();
                
                // Add new zone options
                response.zones.forEach(function(zone) {
                    const option = new Option(zone.name, zone.id, false, false);
                    zoneSelect.append(option);
                });
                
                // Trigger select2 update
                zoneSelect.trigger('change.select2');
                
                // If current zone is not in the new list, reset to "All Zones"
                const zoneExists = response.zones.some(z => z.id == currentZoneId);
                if (!zoneExists && currentZoneId) {
                    zoneSelect.val('').trigger('change');
                    
                    // Reload page to apply filter
                    const url = new URL(window.location.href);
                    url.searchParams.delete('zone_id');
                    window.location.href = url.toString();
                }
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading zones:', error);
            toastr.error('{{ translate('Failed to load zones') }}');
        },
        complete: function() {
            zoneSelect.prop('disabled', false);
        }
    });
}
```

### 4. Country Change Event Trigger
**File:** `resources/views/layouts/admin/app.blade.php`

Added custom event trigger in the `switchCountry()` function:

```javascript
// Trigger custom event for other components to react
$(document).trigger('countryChanged', [countryCode]);
```

## How It Works

### Server-Side Filtering (Primary Method)
1. All store list views already use `Zone::byCountry(session('selected_country'))` in the zone dropdown
2. When a country is selected from the header dropdown, it's stored in the session
3. The page reloads automatically after country selection
4. On page load, the zone dropdown is populated with only zones belonging to the selected country

### Client-Side Filtering (Optional Enhancement)
1. When a country is selected, a custom `countryChanged` event is triggered
2. The event listener calls `updateZoneDropdown()` function
3. An AJAX request is made to `/admin/zone/get-by-country` with the country code
4. The zone dropdown is dynamically updated with filtered zones
5. If the currently selected zone doesn't belong to the new country, it's reset

## Database Relationship

**Zones Table:**
- `country` (integer, foreign key) → references `countries.id`

**Zone Model Relationship:**
```php
public function countryRelation()
{
    return $this->belongsTo(\App\Models\Country::class, 'country', 'id');
}
```

**Zone Model Scope:**
```php
public function scopeByCountry($query, $countryCode = null)
{
    if (!$countryCode || $countryCode === 'all') {
        return $query;
    }
    
    return $query->whereHas('countryRelation', function($q) use ($countryCode) {
        $q->where('iso2', $countryCode);
    });
}
```

## Affected Pages

The zone filter is automatically filtered by country on these pages:
- Store List (`/admin/store/list`)
- Pending Store Requests (`/admin/store/pending-requests`)
- Denied Store Requests (`/admin/store/deny-requests`)
- Store Create/Edit forms
- All dashboard views with zone filters
- All report pages with zone filters

## Testing

1. **Test Country Selection:**
   - Go to Store List page
   - Select a country from the header dropdown
   - Verify that only zones belonging to that country appear in the zone filter

2. **Test "All Countries" Selection:**
   - Select "All Countries" from the header dropdown
   - Verify that all zones appear in the zone filter

3. **Test Zone Filter:**
   - Select a specific country
   - Select a zone from the filtered list
   - Verify that only stores in that zone are displayed

4. **Test Cross-Country Filtering:**
   - Select Country A
   - Select a zone from Country A
   - Switch to Country B
   - Verify that the zone filter resets and shows only Country B zones

## Benefits

1. **Improved User Experience:** Users only see relevant zones for the selected country
2. **Data Accuracy:** Prevents selecting zones from wrong countries
3. **Performance:** Reduces dropdown size when many zones exist
4. **Consistency:** Same filtering logic across all admin pages
5. **Automatic Updates:** Zone dropdown updates automatically when country changes

## Notes

- The implementation uses both server-side (session-based) and client-side (AJAX) filtering
- Server-side filtering is the primary method and works on page load
- Client-side filtering provides real-time updates without page reload
- The page reload after country selection ensures all data is properly filtered
