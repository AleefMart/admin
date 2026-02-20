# Your Currency API Information

## Current API Configuration

### API Provider
**ExchangeRate-API.com (v6)**

### Your Current API Key
```
80191704a84962529406574f
```

**Status**: This is the DEFAULT/DEMO key (shared across all users)

### API Endpoint
```
https://v6.exchangerate-api.com/v6/80191704a84962529406574f/latest/AED
```

### Configuration Location
- **Config File**: `admin/config/services.php`
- **Service Class**: `admin/app/Services/CurrencyService.php`
- **Environment File**: `admin/.env` (not configured yet)

## ⚠️ Important: You're Using a Shared Demo Key

The current API key `80191704a84962529406574f` is a demo/default key that is:
- Shared with other users
- Has limited quota (1,500 requests/month shared)
- May be rate-limited if others use it heavily
- Not recommended for production use

## 🎯 Recommended: Get Your Own FREE API Key

### Step 1: Sign Up (Free)
1. Go to: https://www.exchangerate-api.com/
2. Click "Get Free Key" or "Sign Up"
3. Enter your email address
4. Verify your email
5. Get your personal API key from the dashboard

### Step 2: Add Your API Key to .env
Open `admin/.env` and add this line:
```env
EXCHANGE_RATE_API_KEY=your_personal_api_key_here
```

Example:
```env
EXCHANGE_RATE_API_KEY=abc123def456ghi789jkl012
```

### Step 3: Test Your New Key
Run this command to verify it works:
```bash
cd admin
php artisan currency:test-api
```

You should see:
```
✅ API Response Status: 200
✅ API Result: success
📈 API Quota Remaining: 1500
```

## Your Free Plan Benefits

Once you get your own key, you'll have:
- ✅ **1,500 requests per month** (just for you)
- ✅ **161 currencies** supported
- ✅ **Daily updates** of exchange rates
- ✅ **No credit card** required
- ✅ **HTTPS encryption**
- ✅ **Email support**

## How to Check Your API Usage

### Method 1: Test Command
```bash
php artisan currency:test-api
```

This shows:
- Connection status
- Available currencies
- Sample rates
- **Remaining quota**

### Method 2: Check Logs
Look in `admin/storage/logs/laravel.log` for:
```
Exchange rates updated successfully
- api_quota_remaining: 1450
```

### Method 3: Direct API Call
Visit in your browser:
```
https://v6.exchangerate-api.com/v6/YOUR_API_KEY/latest/AED
```

Response includes:
```json
{
  "result": "success",
  "quota_remaining": 1450,
  "conversion_rates": {
    "USD": 0.272,
    "EUR": 0.251,
    ...
  }
}
```

## API Endpoints You Can Use

### 1. Get Latest Rates
```
GET https://v6.exchangerate-api.com/v6/{api_key}/latest/{base_currency}
```

Example:
```
https://v6.exchangerate-api.com/v6/80191704a84962529406574f/latest/AED
```

### 2. Get Supported Currencies
```
GET https://v6.exchangerate-api.com/v6/{api_key}/codes
```

### 3. Convert Amount
```
GET https://v6.exchangerate-api.com/v6/{api_key}/pair/{from}/{to}/{amount}
```

Example:
```
https://v6.exchangerate-api.com/v6/80191704a84962529406574f/pair/AED/BDT/100
```

## Your Current System Usage

Based on your configuration:
- **Base Currency**: AED (UAE Dirham)
- **Active Currencies**: ~10-15 currencies
- **Update Frequency**: Once per 24 hours
- **Estimated Monthly Usage**: ~300-450 API calls
- **Free Tier Limit**: 1,500 calls/month
- **Usage**: ~20-30% of free tier ✅

## Commands Available

### Update Exchange Rates
```bash
php artisan currency:update-rates
```

### Test API Connection
```bash
php artisan currency:test-api
```

### List Supported Currencies
```bash
php artisan currency:list-supported
```

### Setup Multi-Currency
```bash
php artisan currency:setup
```

## Troubleshooting

### If API Calls Fail

1. **Check API Key**
   ```bash
   php artisan config:clear
   php artisan cache:clear
   php artisan currency:test-api
   ```

2. **Check Internet Connection**
   ```bash
   curl https://v6.exchangerate-api.com/v6/80191704a84962529406574f/latest/AED
   ```

3. **Check Logs**
   ```bash
   tail -f storage/logs/laravel.log
   ```

### If Quota Exceeded

Error message: `"error-type": "quota-reached"`

Solutions:
1. Wait for monthly reset (1st of each month)
2. Get your own API key (separate quota)
3. Upgrade to paid plan ($9.99/month for 100,000 requests)

## Next Steps

1. ✅ Get your own free API key from https://www.exchangerate-api.com/
2. ✅ Add it to your `.env` file
3. ✅ Test it with `php artisan currency:test-api`
4. ✅ Monitor usage in logs
5. ✅ Set up daily cron job for automatic updates

## Support

- **API Documentation**: https://www.exchangerate-api.com/docs/overview
- **API Support**: support@exchangerate-api.com
- **Status Page**: https://status.exchangerate-api.com/

---

**Last Updated**: $(date)
**Your Current Key**: `80191704a84962529406574f` (Default/Demo)
**Recommendation**: Get your own free key for better reliability
