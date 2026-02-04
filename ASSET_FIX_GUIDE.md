# Asset 404 Fix Guide

## Problem
Assets are returning 404 errors when accessing the application.

## Quick Fix (Run this first)

1. **Run the fix script:**
   ```
   fix-assets-404.bat
   ```

2. **Restart your server:**
   ```
   run-server.bat
   ```

## Manual Solutions

### Solution 1: Clear All Caches
```batch
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
C:\xampp\php\php.exe artisan route:clear
C:\xampp\php\php.exe artisan view:clear
C:\xampp\php\php.exe artisan optimize:clear
```

### Solution 2: Create Storage Symlink
```batch
C:\xampp\php\php.exe artisan storage:link
```

### Solution 3: Fix Permissions (Windows)
```batch
icacls public /grant Everyone:F /T
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T
```

### Solution 4: Check .htaccess
Make sure `public/.htaccess` exists and has proper rewrite rules.

### Solution 5: Verify APP_URL in .env
```
APP_URL=http://localhost:8000
```

## Common Issues

### Issue 1: Assets loading with /public/ prefix
**Symptom:** URLs like `http://localhost:8000/public/assets/admin/css/style.css`

**Fix:** The route in `routes/web.php` (line 30-36) handles this automatically.

### Issue 2: 404 on all assets
**Symptom:** All CSS, JS, images return 404

**Causes:**
- Server not running from correct directory
- .htaccess not working
- Mod_rewrite not enabled in Apache

**Fix:**
1. Make sure you're running `run-server.bat` from the admin folder
2. Check if Apache mod_rewrite is enabled in XAMPP

### Issue 3: Storage images not loading
**Symptom:** Uploaded images return 404

**Fix:**
```batch
C:\xampp\php\php.exe artisan storage:link
```

## Verification Steps

After applying fixes:

1. Visit: `http://localhost:8000/assets/admin/css/bootstrap.min.css`
   - Should load CSS file

2. Check browser console (F12) for 404 errors

3. Verify storage link exists:
   - Check if `public/storage` folder exists
   - It should be a symlink to `storage/app/public`

## Still Having Issues?

1. **Check PHP version:**
   ```batch
   C:\xampp\php\php.exe -v
   ```
   Should be PHP 7.4 or higher

2. **Check Laravel version:**
   ```batch
   C:\xampp\php\php.exe artisan --version
   ```

3. **Check file permissions:**
   - Make sure XAMPP has read access to the admin folder
   - Run XAMPP as Administrator if needed

4. **Check Apache configuration:**
   - Open XAMPP Control Panel
   - Click "Config" for Apache
   - Verify DocumentRoot points to correct location

5. **Use built-in PHP server (recommended for development):**
   ```batch
   run-server.bat
   ```
   This uses PHP's built-in server and avoids Apache configuration issues.
