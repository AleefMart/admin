# Migration Requirements for Zone Cascading Dropdowns

## ⚠️ YES, Migrations Are REQUIRED!

The cascading dropdowns feature requires database changes. Here's what needs to be migrated:

## Required Migrations

### 1. Create States Table ✅
**File:** `database/migrations/2026_03_02_000001_create_states_table.php`

**What it does:**
- Creates `states` table to store states/provinces for each country
- Adds foreign key to `countries` table

**Table Structure:**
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

**Why needed?** To store state/province data for cascading dropdown.

---

### 2. Create Cities Table ✅
**File:** `database/migrations/2026_03_02_000002_create_cities_table.php`

**What it does:**
- Creates `cities` table to store cities for each state
- Adds foreign keys to `states` and `countries` tables

**Table Structure:**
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

**Why needed?** To store city data for cascading dropdown.

---

### 3. Add Columns to Zones Table ✅
**File:** `database/migrations/2026_03_02_000003_add_state_city_currency_to_zones_table.php`

**What it does:**
- Adds `state_id` column to zones table
- Adds `city_id` column to zones table
- Adds `currency_code` column to zones table
- Adds `currency_symbol` column to zones table
- Adds foreign key constraints

**SQL:**
```sql
ALTER TABLE zones 
ADD COLUMN state_id BIGINT NULL AFTER country,
ADD COLUMN city_id BIGINT NULL AFTER state_id,
ADD COLUMN currency_code VARCHAR(10) NULL AFTER city_id,
ADD COLUMN currency_symbol VARCHAR(10) NULL AFTER currency_code,
ADD FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE SET NULL,
ADD FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL;
```

**Why needed?** To store state, city, and currency information for each zone.

---

## How to Run Migrations

### Step 1: Check Current Migration Status
```bash
php artisan migrate:status
```

### Step 2: Run the Migrations
```bash
php artisan migrate
```

This will:
1. Create `states` table
2. Create `cities` table
3. Add new columns to `zones` table

### Step 3: Verify Tables Were Created
```bash
php artisan tinker
```

Then run:
```php
Schema::hasTable('states')  // Should return true
Schema::hasTable('cities')  // Should return true
Schema::hasColumn('zones', 'state_id')  // Should return true
Schema::hasColumn('zones', 'city_id')  // Should return true
```

---

## What Happens If You Don't Run Migrations?

### ❌ Without Migrations:

1. **States dropdown won't work**
   - API call to get states will fail
   - Error: `Table 'states' doesn't exist`

2. **Cities dropdown won't work**
   - API call to get cities will fail
   - Error: `Table 'cities' doesn't exist`

3. **Zone creation will fail**
   - Error: `Unknown column 'state_id' in 'field list'`
   - Error: `Unknown column 'city_id' in 'field list'`
   - Error: `Unknown column 'currency_code' in 'field list'`

4. **Form will show errors**
   - Dropdowns will be empty
   - JavaScript errors in console
   - Cannot save zone data

### ✅ With Migrations:

1. ✅ States table exists → States dropdown works
2. ✅ Cities table exists → Cities dropdown works
3. ✅ Zones table has new columns → Zone creation works
4. ✅ Cascading dropdowns work perfectly
5. ✅ Currency auto-fills correctly

---

## Migration Order (Important!)

The migrations MUST run in this order:

```
1. create_states_table          (2026_03_02_000001)
   ↓
2. create_cities_table          (2026_03_02_000002)
   ↓
3. add_state_city_to_zones      (2026_03_02_000003)
```

**Why?** Because:
- Cities table references states table (foreign key)
- Zones table references states and cities tables (foreign keys)
- Must create parent tables before child tables

The migration file names are numbered to ensure correct order:
- `000001` runs first
- `000002` runs second
- `000003` runs third

---

## After Migration: Seed Data

After running migrations, you need to populate the tables with data:

### Option 1: Manual Insert (Quick Test)
```sql
-- Add a state
INSERT INTO states (name, country_id, state_code, is_active) 
VALUES ('Maharashtra', 1, 'MH', 1);

-- Add a city
INSERT INTO cities (name, state_id, country_id, city_code, is_active) 
VALUES ('Mumbai', 1, 1, 'MUM', 1);
```

### Option 2: Create a Seeder (Recommended)
```bash
php artisan make:seeder StatesCitiesSeeder
```

Then populate with your country's states and cities.

### Option 3: Import from CSV
Create an import tool to bulk import states and cities from a CSV file.

---

## Rollback (If Needed)

If you need to undo the migrations:

```bash
php artisan migrate:rollback --step=3
```

This will:
1. Remove columns from zones table
2. Drop cities table
3. Drop states table

---

## Database Schema After Migration

### States Table
```
+------------+------------------+------+-----+---------+----------------+
| Field      | Type             | Null | Key | Default | Extra          |
+------------+------------------+------+-----+---------+----------------+
| id         | bigint unsigned  | NO   | PRI | NULL    | auto_increment |
| name       | varchar(255)     | NO   |     | NULL    |                |
| country_id | bigint unsigned  | NO   | MUL | NULL    |                |
| state_code | varchar(255)     | YES  |     | NULL    |                |
| is_active  | tinyint(1)       | NO   |     | 1       |                |
| created_at | timestamp        | YES  |     | NULL    |                |
| updated_at | timestamp        | YES  |     | NULL    |                |
+------------+------------------+------+-----+---------+----------------+
```

### Cities Table
```
+------------+------------------+------+-----+---------+----------------+
| Field      | Type             | Null | Key | Default | Extra          |
+------------+------------------+------+-----+---------+----------------+
| id         | bigint unsigned  | NO   | PRI | NULL    | auto_increment |
| name       | varchar(255)     | NO   |     | NULL    |                |
| state_id   | bigint unsigned  | NO   | MUL | NULL    |                |
| country_id | bigint unsigned  | NO   | MUL | NULL    |                |
| city_code  | varchar(255)     | YES  |     | NULL    |                |
| is_active  | tinyint(1)       | NO   |     | 1       |                |
| created_at | timestamp        | YES  |     | NULL    |                |
| updated_at | timestamp        | YES  |     | NULL    |                |
+------------+------------------+------+-----+---------+----------------+
```

### Zones Table (New Columns)
```
+----------------+------------------+------+-----+---------+-------+
| Field          | Type             | Null | Key | Default | Extra |
+----------------+------------------+------+-----+---------+-------+
| ...existing columns...                                          |
| country        | bigint unsigned  | NO   | MUL | NULL    |       |
| state_id       | bigint unsigned  | YES  | MUL | NULL    |       | ← NEW
| city_id        | bigint unsigned  | YES  | MUL | NULL    |       | ← NEW
| currency_code  | varchar(10)      | YES  |     | NULL    |       | ← NEW
| currency_symbol| varchar(10)      | YES  |     | NULL    |       | ← NEW
| ...existing columns...                                          |
+----------------+------------------+------+-----+---------+-------+
```

---

## Summary

### ✅ YES, Migrations Are Required!

**3 migration files need to be run:**
1. ✅ Create states table
2. ✅ Create cities table
3. ✅ Add columns to zones table

**Command to run:**
```bash
php artisan migrate
```

**After migration:**
- Seed states and cities data
- Test the cascading dropdowns
- Create zones with country → state → city → currency

**Without migrations:**
- ❌ Feature won't work
- ❌ Database errors
- ❌ Cannot create zones

---

## Quick Start Checklist

- [ ] Run `php artisan migrate`
- [ ] Verify tables created successfully
- [ ] Add sample states for your countries
- [ ] Add sample cities for your states
- [ ] Test zone creation form
- [ ] Verify cascading dropdowns work
- [ ] Create a zone with all fields

**The migrations are essential for this feature to work!** 🚀
