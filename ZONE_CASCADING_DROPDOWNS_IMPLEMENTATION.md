# Zone Cascading Dropdowns Implementation

## Overview
Implemented a complete cascading dropdown system for zone creation/editing with:
- Country → State → City → Currency (auto-filled)

## Features Implemented

### 1. Database Structure

#### New Tables Created:
- **states** table - Stores states/provinces for each country
- **cities** table - Stores cities for each state
- **zones** table - Extended with state_id, city_id, currency_code, currency_symbol

#### Migrations Created:
1. `2026_03_02_000001_create_states_table.php`
2. `2026_03_02_000002_create_cities_table.php`
3. `2026_03_02_000003_add_state_city_currency_to_zones_table.php`

### 2. Models Created

#### State Model (`app/Models/State.php`)
```php
- Relationships: country(), cities(), zones()
- Scopes: active(), byCountry()
```

#### City Model (`app/Models/City.php`)
```php
- Relationships: state(), country(), zones()
- Scopes: active(), byState(), byCountry()
```

#### Zone Model Updated
```php
- Added relationships: state(), city()
- Added fillable fields: state_id, city_id, currency_code, currency_symbol
```

### 3. API Endpoints

Added 3 new AJAX endpoints in `ZoneController`:

1. **Get States by Country**
   - Route: `GET /admin/zone/get-states-by-country`
   - Parameter: `country_id`
   - Returns: List of active states for the country

2. **Get Cities by State**
   - Route: `GET /admin/zone/get-cities-by-state`
   - Parameter: `state_id`
   - Returns: List of active cities for the state

3. **Get Country Currency**
   - Route: `GET /admin/zone/get-country-currency`
   - Parameter: `country_id`
   - Returns: Currency code and symbol for the country

### 4. Form Fields

#### Zone Creation Form (`index.blade.php`)
```
Row 1:
- Country (dropdown, required) - Triggers state loading
- State (dropdown, optional) - Triggers city loading

Row 2:
- City (dropdown, optional)
- Currency (read-only, auto-filled from country)
```

#### Zone Edit Form (`edit.blade.php`)
Same layout with pre-populated values from existing zone data.

### 5. Cascading Logic

```
User selects Country
    ↓
    → Auto-fills Currency (code + symbol)
    → Loads States for that country
    → Enables State dropdown
    ↓
User selects State
    ↓
    → Loads Cities for that state
    → Enables City dropdown
    ↓
User selects City (optional)
    ↓
    → Zone is ready to be created/updated
```

### 6. JavaScript Implementation

#### Features:
- **Auto-loading**: States load when country is selected
- **Auto-loading**: Cities load when state is selected
- **Auto-filling**: Currency fills automatically from country
- **Smart enabling**: Dropdowns are disabled until parent is selected
- **Pre-selection**: Edit form pre-selects existing values
- **Cascading reset**: Changing country resets state and city

#### Key Functions:
```javascript
// Country change handler
$('#country_id').on('change', function() {
    // 1. Reset state and city dropdowns
    // 2. Update currency display
    // 3. Load states via AJAX
});

// State change handler
$('#state_id').on('change', function() {
    // 1. Reset city dropdown
    // 2. Load cities via AJAX
});
```

## How to Use

### Step 1: Run Migrations
```bash
php artisan migrate
```

This will create:
- `states` table
- `cities` table
- Add columns to `zones` table (state_id, city_id, currency_code, currency_symbol)

### Step 2: Seed Data (Optional)
You'll need to populate the states and cities tables. Example:

```php
// For India
$india = Country::where('iso2', 'IN')->first();

// Add states
$maharashtra = State::create([
    'name' => 'Maharashtra',
    'country_id' => $india->id,
    'state_code' => 'MH',
    'is_active' => true
]);

// Add cities
City::create([
    'name' => 'Mumbai',
    'state_id' => $maharashtra->id,
    'country_id' => $india->id,
    'city_code' => 'MUM',
    'is_active' => true
]);
```

### Step 3: Create a Zone

1. Go to "Add New Business Zone"
2. Select **Country** (required)
   - Currency auto-fills
   - States dropdown loads
3. Select **State** (optional)
   - Cities dropdown loads
4. Select **City** (optional)
5. Fill zone name, display name
6. Draw zone on map
7. Submit

## Database Schema

### States Table
```sql
CREATE TABLE states (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    country_id BIGINT NOT NULL,
    state_code VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE CASCADE
);
```

### Cities Table
```sql
CREATE TABLE cities (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    state_id BIGINT NOT NULL,
    country_id BIGINT NOT NULL,
    city_code VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE CASCADE,
    FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE CASCADE
);
```

### Zones Table (Updated)
```sql
ALTER TABLE zones ADD COLUMN state_id BIGINT NULL AFTER country;
ALTER TABLE zones ADD COLUMN city_id BIGINT NULL AFTER state_id;
ALTER TABLE zones ADD COLUMN currency_code VARCHAR(10) NULL AFTER city_id;
ALTER TABLE zones ADD COLUMN currency_symbol VARCHAR(10) NULL AFTER currency_code;
ALTER TABLE zones ADD FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE SET NULL;
ALTER TABLE zones ADD FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL;
```

## API Response Examples

### Get States by Country
**Request:**
```
GET /admin/zone/get-states-by-country?country_id=1
```

**Response:**
```json
{
    "success": true,
    "states": [
        {
            "id": 1,
            "name": "Maharashtra",
            "state_code": "MH"
        },
        {
            "id": 2,
            "name": "Gujarat",
            "state_code": "GJ"
        }
    ]
}
```

### Get Cities by State
**Request:**
```
GET /admin/zone/get-cities-by-state?state_id=1
```

**Response:**
```json
{
    "success": true,
    "cities": [
        {
            "id": 1,
            "name": "Mumbai",
            "city_code": "MUM"
        },
        {
            "id": 2,
            "name": "Pune",
            "city_code": "PUN"
        }
    ]
}
```

### Get Country Currency
**Request:**
```
GET /admin/zone/get-country-currency?country_id=1
```

**Response:**
```json
{
    "success": true,
    "currency_code": "INR",
    "currency_symbol": "₹"
}
```

## Files Modified/Created

### Created:
1. ✅ `database/migrations/2026_03_02_000001_create_states_table.php`
2. ✅ `database/migrations/2026_03_02_000002_create_cities_table.php`
3. ✅ `database/migrations/2026_03_02_000003_add_state_city_currency_to_zones_table.php`
4. ✅ `app/Models/State.php`
5. ✅ `app/Models/City.php`

### Modified:
1. ✅ `app/Models/Zone.php` - Added relationships and fillable fields
2. ✅ `app/Services/ZoneService.php` - Added state, city, currency handling
3. ✅ `app/Http/Controllers/Admin/Zone/ZoneController.php` - Added 3 API endpoints
4. ✅ `routes/admin/routes.php` - Added 3 new routes
5. ✅ `resources/views/admin-views/zone/index.blade.php` - Added cascading dropdowns + JS
6. ✅ `resources/views/admin-views/zone/edit.blade.php` - Added cascading dropdowns + JS

## Benefits

1. ✅ **Better Organization** - Zones can be organized by country, state, and city
2. ✅ **Currency Tracking** - Each zone knows its currency
3. ✅ **User-Friendly** - Cascading dropdowns guide users through selection
4. ✅ **Flexible** - State and city are optional (only country is required)
5. ✅ **Auto-Fill** - Currency is automatically set from country
6. ✅ **Scalable** - Easy to add more states and cities

## Testing Checklist

- [ ] Run migrations successfully
- [ ] Add sample states and cities to database
- [ ] Create new zone with country only
- [ ] Create new zone with country + state
- [ ] Create new zone with country + state + city
- [ ] Verify currency auto-fills when country is selected
- [ ] Edit existing zone and change country
- [ ] Edit existing zone and change state
- [ ] Verify cascading works (changing country resets state/city)
- [ ] Verify zone list shows state and city names

## Next Steps

1. **Seed Data**: Create a seeder to populate states and cities for your countries
2. **Admin Panel**: Create admin pages to manage states and cities
3. **Import Tool**: Create a tool to import states/cities from CSV
4. **Validation**: Add validation to ensure state belongs to selected country
5. **Display**: Show state and city in zone list table

## Sample Seeder

Create `database/seeders/StatesCitiesSeeder.php`:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Country;
use App\Models\State;
use App\Models\City;

class StatesCitiesSeeder extends Seeder
{
    public function run()
    {
        // India
        $india = Country::where('iso2', 'IN')->first();
        if ($india) {
            $maharashtra = State::create([
                'name' => 'Maharashtra',
                'country_id' => $india->id,
                'state_code' => 'MH',
            ]);
            
            City::create([
                'name' => 'Mumbai',
                'state_id' => $maharashtra->id,
                'country_id' => $india->id,
            ]);
            
            City::create([
                'name' => 'Pune',
                'state_id' => $maharashtra->id,
                'country_id' => $india->id,
            ]);
        }
        
        // UAE
        $uae = Country::where('iso2', 'AE')->first();
        if ($uae) {
            $dubai = State::create([
                'name' => 'Dubai',
                'country_id' => $uae->id,
                'state_code' => 'DU',
            ]);
            
            City::create([
                'name' => 'Dubai City',
                'state_id' => $dubai->id,
                'country_id' => $uae->id,
            ]);
        }
    }
}
```

Run: `php artisan db:seed --class=StatesCitiesSeeder`

## Summary

The zone creation form now has a complete cascading dropdown system:
- **Country** (required) → Loads states + auto-fills currency
- **State** (optional) → Loads cities
- **City** (optional)
- **Currency** (auto-filled, read-only)

This provides a much better user experience and data organization! 🎉
