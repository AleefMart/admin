# Store List API Not Loading Data - Diagnostic Guide

## API Endpoint
`/admin/store/list?zone_id=21`

## Controller Method
`app/Http/Controllers/Admin/VendorController.php` - `list()` method (Line 589)

## ROOT CAUSE IDENTIFIED ⚠️

### **ZoneScope Global Filter**
The Store model has a **global scope** (`app/Scopes/ZoneScope.php`) that automatically filters stores based on the logged-in admin user's zone.

**Critical Logic:**
```php
// In ZoneScope.php
if(auth('admin')->user() && auth('admin')->user()->role_id != 1 && auth('admin')->user()->zone_id)
{
    // For Store model:
    $builder->where('zone_id', auth('admin')->user()->zone_id);
}
```

**This means:**
- If the logged-in admin has `role_id != 1` (not super admin)
- AND the admin has a `zone_id` assigned
- The query will ONLY show stores from the admin's assigned zone
- **The `zone_id=21` parameter in the URL is IGNORED if the admin's zone is different**

## Possible Reasons for No Data

### 1. **Admin User Zone Mismatch** ⭐ MOST LIKELY
The logged-in admin user's `zone_id` doesn't match zone 21.

**Check:**
```sql
SELECT id, name, role_id, zone_id FROM admins WHERE id = [current_admin_id];
```

**Solution:**
- If admin has `zone_id = 5`, they can ONLY see stores in zone 5, regardless of URL parameter
- Super admin (`role_id = 1`) can see all zones
- Admin without zone_id can see all zones

### 2. **No Stores in Zone 21**
There might not be any stores assigned to zone_id 21.

**Check:**
```sql
SELECT COUNT(*) FROM stores WHERE zone_id = 21;
```

### 3. **Vendor Status Filter**
The query filters for vendors with `status = 1` (active):
```php
->whereHas('vendor', function($query){
    return $query->where('status', 1);
})
```

**Check:**
```sql
SELECT s.*, v.status as vendor_status 
FROM stores s 
JOIN vendors v ON s.vendor_id = v.id 
WHERE s.zone_id = 21;
```

If vendors have `status = 0` or `status = NULL`, they won't appear.

### 4. **Country Filter Active**
The code applies country filtering:
```php
->when(\App\Services\CountryFilterService::isFilterActive(), function($query){
    return \App\Services\CountryFilterService::filterStores($query);
})
```

**Check:**
- Is country filtering enabled in your session?
- Are stores in zone 21 assigned to the selected country?

```sql
SELECT s.*, s.country_code 
FROM stores s 
WHERE s.zone_id = 21;
```

### 5. **Module Filter**
The query filters by current module:
```php
->module(Config::get('module.current_module_id'))
```

**Check:**
- What is the current module ID in your session?
- Do stores in zone 21 belong to this module?

```sql
SELECT s.*, s.module_id 
FROM stores s 
WHERE s.zone_id = 21;
```

### 6. **Type Filter**
If `type` parameter is passed (default is 'all'), it filters stores:
```php
->type($type)
```

**Check:**
```sql
SELECT s.*, s.store_type, s.veg, s.non_veg 
FROM stores s 
WHERE s.zone_id = 21;
```

### 7. **Zone 21 Doesn't Exist**
The zone itself might not exist in the database.

**Check:**
```sql
SELECT * FROM zones WHERE id = 21;
```

### 8. **Soft Deletes**
If the Store model uses soft deletes, deleted stores won't appear.

**Check:**
```sql
SELECT * FROM stores WHERE zone_id = 21 AND deleted_at IS NULL;
```

## Debugging Steps

### Step 1: Check Current Admin User Zone
```sql
SELECT id, name, email, role_id, zone_id 
FROM admins 
WHERE id = [your_admin_id];
```

**Interpretation:**
- `role_id = 1`: Super admin - can see all zones
- `role_id != 1` AND `zone_id = NULL`: Can see all zones
- `role_id != 1` AND `zone_id = X`: Can ONLY see stores in zone X

### Step 2: Check if Zone Exists
```sql
SELECT * FROM zones WHERE id = 21;
```

### Step 3: Check Stores in Zone
```sql
SELECT 
    s.id,
    s.name,
    s.zone_id,
    s.module_id,
    s.store_type,
    s.country_code,
    s.veg,
    s.non_veg,
    v.status as vendor_status,
    v.f_name,
    v.l_name
FROM stores s
LEFT JOIN vendors v ON s.vendor_id = v.id
WHERE s.zone_id = 21;
```

### Step 4: Check Current Module and Filters
Add this to your controller temporarily:
```php
dd([
    'admin_user' => auth('admin')->user()->only(['id', 'name', 'role_id', 'zone_id']),
    'zone_id_param' => $zone_id,
    'current_module' => Config::get('module.current_module_id'),
    'type' => $type,
    'country_filter_active' => \App\Services\CountryFilterService::isFilterActive(),
    'stores_in_zone_21' => Store::withoutGlobalScope(\App\Scopes\ZoneScope::class)
        ->where('zone_id', 21)->count(),
    'stores_with_active_vendor' => Store::withoutGlobalScope(\App\Scopes\ZoneScope::class)
        ->where('zone_id', 21)
        ->whereHas('vendor', function($q){ $q->where('status', 1); })
        ->count()
]);
```

### Step 5: Test Without Global Scope
Temporarily bypass the ZoneScope:
```php
$stores = Store::withoutGlobalScope(\App\Scopes\ZoneScope::class)
    ->where('zone_id', 21)
    ->get();
dd($stores);
```

## Solutions

### Solution 1: Login as Super Admin
Super admins (`role_id = 1`) can see all zones.

### Solution 2: Change Admin's Zone
Update the admin user's zone to 21:
```sql
UPDATE admins SET zone_id = 21 WHERE id = [admin_id];
```

### Solution 3: Remove Admin's Zone Restriction
Allow admin to see all zones:
```sql
UPDATE admins SET zone_id = NULL WHERE id = [admin_id];
```

### Solution 4: Activate Vendors
If vendors are inactive:
```sql
UPDATE vendors v
JOIN stores s ON v.id = s.vendor_id
SET v.status = 1
WHERE s.zone_id = 21 AND v.status != 1;
```

### Solution 5: Check Module Assignment
Ensure stores have the correct module:
```sql
SELECT DISTINCT module_id FROM stores WHERE zone_id = 21;
```

Then switch to that module in the admin panel.

## Quick Diagnostic Query

Run this comprehensive query to see all potential issues:
```sql
SELECT 
    'Admin Info' as check_type,
    CONCAT('Role: ', a.role_id, ', Zone: ', COALESCE(a.zone_id, 'NULL')) as result
FROM admins a
WHERE a.id = [your_admin_id]

UNION ALL

SELECT 
    'Zone 21 Exists',
    CASE WHEN COUNT(*) > 0 THEN 'YES' ELSE 'NO' END
FROM zones WHERE id = 21

UNION ALL

SELECT 
    'Total Stores in Zone 21',
    CAST(COUNT(*) AS CHAR)
FROM stores WHERE zone_id = 21

UNION ALL

SELECT 
    'Active Vendors in Zone 21',
    CAST(COUNT(*) AS CHAR)
FROM stores s
JOIN vendors v ON s.vendor_id = v.id
WHERE s.zone_id = 21 AND v.status = 1

UNION ALL

SELECT 
    'Modules in Zone 21',
    GROUP_CONCAT(DISTINCT module_id)
FROM stores WHERE zone_id = 21;
```

## Testing the API

Use this curl command to test:
```bash
curl -X GET "http://your-domain/admin/store/list?zone_id=21" \
  -H "Cookie: your-session-cookie"
```

Or use browser console:
```javascript
fetch('/admin/store/list?zone_id=21')
  .then(r => r.text())
  .then(console.log);
```

## Summary

The most likely reason is that the logged-in admin user has a `zone_id` that doesn't match zone 21, and the ZoneScope global filter is preventing them from seeing stores in other zones. Check the admin's role and zone assignment first.
