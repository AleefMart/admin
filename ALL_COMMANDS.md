# Complete Laravel Command Reference

## 🚀 Quick Start Commands

### Run the Project
```batch
cd admin
run-server.bat
```
Then visit: `http://localhost:8000`

---

## 🔧 Clear & Rebuild Commands

### Clear All Caches (Most Common Fix)
```batch
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
C:\xampp\php\php.exe artisan route:clear
C:\xampp\php\php.exe artisan view:clear
C:\xampp\php\php.exe artisan optimize:clear
```

### Clear Individual Caches
```batch
# Clear configuration cache
C:\xampp\php\php.exe artisan config:clear

# Clear application cache
C:\xampp\php\php.exe artisan cache:clear

# Clear route cache
C:\xampp\php\php.exe artisan route:clear

# Clear compiled views
C:\xampp\php\php.exe artisan view:clear

# Clear all optimization
C:\xampp\php\php.exe artisan optimize:clear
```

### Rebuild/Optimize Application
```batch
# Cache configuration (production)
C:\xampp\php\php.exe artisan config:cache

# Cache routes (production)
C:\xampp\php\php.exe artisan route:cache

# Cache views
C:\xampp\php\php.exe artisan view:cache

# Optimize everything (production)
C:\xampp\php\php.exe artisan optimize
```

---

## 🗄️ Database Commands

### Run Migrations
```batch
# Run all pending migrations
C:\xampp\php\php.exe artisan migrate

# Run migrations with seed data
C:\xampp\php\php.exe artisan migrate --seed

# Rollback last migration
C:\xampp\php\php.exe artisan migrate:rollback

# Rollback all migrations
C:\xampp\php\php.exe artisan migrate:reset

# Drop all tables and re-migrate
C:\xampp\php\php.exe artisan migrate:fresh

# Drop all tables, re-migrate, and seed
C:\xampp\php\php.exe artisan migrate:fresh --seed
```

### Seed Database
```batch
# Run all seeders
C:\xampp\php\php.exe artisan db:seed

# Run specific seeder
C:\xampp\php\php.exe artisan db:seed --class=UserSeeder
```

---

## 📦 Composer Commands

### Install Dependencies
```batch
# Install all dependencies
composer install

# Install without dev dependencies (production)
composer install --no-dev

# Update all dependencies
composer update

# Update specific package
composer update vendor/package

# Dump autoload
composer dump-autoload
```

---

## 🔐 Storage & Permissions

### Create Storage Link
```batch
C:\xampp\php\php.exe artisan storage:link
```

### Fix Permissions (Windows)
```batch
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T
icacls public /grant Everyone:F /T
```

---

## 🔑 Generate Keys

### Generate Application Key
```batch
C:\xampp\php\php.exe artisan key:generate
```

---

## 👤 User Management

### Create Admin User
```batch
C:\xampp\php\php.exe create_admin.php
```
Default credentials:
- Email: admin@gmail.com
- Password: password

---

## 🧹 Complete Rebuild Commands

### Option 1: Soft Rebuild (Keep Database)
```batch
# Clear all caches
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
C:\xampp\php\php.exe artisan route:clear
C:\xampp\php\php.exe artisan view:clear
C:\xampp\php\php.exe artisan optimize:clear

# Reinstall dependencies
composer install

# Create storage link
C:\xampp\php\php.exe artisan storage:link

# Fix permissions
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T

# Optimize
C:\xampp\php\php.exe artisan optimize
```

### Option 2: Hard Rebuild (Reset Database)
```batch
# Use the fresh start script
fresh-start.bat
```
⚠️ WARNING: This will delete all database data!

### Option 3: Manual Hard Rebuild
```batch
# Clear all caches
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
C:\xampp\php\php.exe artisan route:clear
C:\xampp\php\php.exe artisan view:clear
C:\xampp\php\php.exe artisan optimize:clear

# Drop and recreate database
C:\xampp\php\php.exe artisan migrate:fresh --seed

# Create storage link
C:\xampp\php\php.exe artisan storage:link

# Fix permissions
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T

# Create admin user
C:\xampp\php\php.exe create_admin.php

# Optimize
C:\xampp\php\php.exe artisan optimize
```

---

## 🐛 Debugging Commands

### Check Application Status
```batch
# Check Laravel version
C:\xampp\php\php.exe artisan --version

# Check PHP version
C:\xampp\php\php.exe -v

# List all routes
C:\xampp\php\php.exe artisan route:list

# Check environment
C:\xampp\php\php.exe artisan env

# Run diagnostics
diagnose-assets.bat
```

### View Logs
```batch
# View latest log
type storage\logs\laravel.log

# View last 50 lines
powershell -command "Get-Content storage\logs\laravel.log -Tail 50"
```

---

## 🔄 Queue Commands

### Run Queue Worker
```batch
# Run queue worker
C:\xampp\php\php.exe artisan queue:work

# Run queue worker with specific connection
C:\xampp\php\php.exe artisan queue:work redis

# Process one job
C:\xampp\php\php.exe artisan queue:work --once

# Restart queue workers
C:\xampp\php\php.exe artisan queue:restart
```

---

## 📝 Maintenance Mode

### Enable Maintenance Mode
```batch
C:\xampp\php\php.exe artisan down
```

### Disable Maintenance Mode
```batch
C:\xampp\php\php.exe artisan up
```

---

## 🎯 Custom Batch Scripts (Already Created)

### Run Server
```batch
run-server.bat
```

### Fresh Start (Reset Everything)
```batch
fresh-start.bat
```

### Fix Assets 404
```batch
fix-assets-404.bat
```

### Diagnose Issues
```batch
diagnose-assets.bat
```

### Check Status
```batch
check-status.bat
```

### Rebuild Project
```batch
rebuild.bat
```

---

## 🚨 Emergency Fix Commands

### When Nothing Works
```batch
# 1. Clear everything
C:\xampp\php\php.exe artisan optimize:clear
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
C:\xampp\php\php.exe artisan route:clear
C:\xampp\php\php.exe artisan view:clear

# 2. Delete cached files manually
del /f /s /q bootstrap\cache\*.php
del /f /s /q storage\framework\cache\*
del /f /s /q storage\framework\views\*
del /f /s /q storage\framework\sessions\*

# 3. Reinstall dependencies
composer dump-autoload

# 4. Recreate storage link
rmdir public\storage
C:\xampp\php\php.exe artisan storage:link

# 5. Fix permissions
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T

# 6. Restart server
run-server.bat
```

---

## 📋 Daily Development Workflow

### Starting Work
```batch
cd admin
run-server.bat
```

### After Pulling Code
```batch
composer install
C:\xampp\php\php.exe artisan migrate
C:\xampp\php\php.exe artisan cache:clear
```

### Before Committing
```batch
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
```

### Deploying to Production
```batch
composer install --no-dev --optimize-autoloader
C:\xampp\php\php.exe artisan config:cache
C:\xampp\php\php.exe artisan route:cache
C:\xampp\php\php.exe artisan view:cache
C:\xampp\php\php.exe artisan migrate --force
```

---

## 🎓 Tips

1. **Always clear cache** after changing config files
2. **Never cache in development** - only in production
3. **Use `run-server.bat`** instead of Apache for easier debugging
4. **Check logs** in `storage/logs/laravel.log` when errors occur
5. **Backup database** before running `migrate:fresh`

---

## 🆘 Quick Problem Solvers

| Problem | Solution |
|---------|----------|
| Assets 404 | `fix-assets-404.bat` |
| Config not updating | `php artisan config:clear` |
| Routes not working | `php artisan route:clear` |
| Views not updating | `php artisan view:clear` |
| Database issues | `php artisan migrate:fresh --seed` |
| Permission errors | `icacls storage /grant Everyone:F /T` |
| Storage images 404 | `php artisan storage:link` |
| Composer errors | `composer dump-autoload` |
| Everything broken | `fresh-start.bat` |

---

## 📞 Need Help?

1. Run diagnostics: `diagnose-assets.bat`
2. Check logs: `storage\logs\laravel.log`
3. Read guides: `ASSET_FIX_GUIDE.md` and `FIX_ASSETS_README.md`
