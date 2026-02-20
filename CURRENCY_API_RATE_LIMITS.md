# Currency Exchange Rate API - Rate Limits & Information

## API Provider
**ExchangeRate-API.com (v6)**
- Website: https://www.exchangerate-api.com/
- Documentation: https://www.exchangerate-api.com/docs/overview

## Current Configuration
- **API Key**: `80191704a84962529406574f` (Default/Demo Key)
- **Base URL**: `https://v6.exchangerate-api.com/v6/`
- **Endpoint**: `https://v6.exchangerate-api.com/v6/{api_key}/latest/{base_currency}`

## Rate Limits by Plan

### Free Plan (Current - Default Key)
- **Requests per Month**: 1,500 requests
- **Requests per Day**: ~50 requests
- **Cost**: FREE
- **Features**:
  - 161 currencies supported
  - Daily rate updates
  - HTTPS encryption
  - No credit card required
  - Basic support

### Standard Plan
- **Requests per Month**: 100,000 requests
- **Cost**: $9.99/month
- **Features**:
  - All Free plan features
  - Higher request limits
  - Priority support
  - Historical data access

### Professional Plan
- **Requests per Month**: 1,500,000 requests
- **Cost**: $49.99/month
- **Features**:
  - All Standard plan features
  - Even higher limits
  - Premium support
  - Advanced features

### Enterprise Plan
- **Requests per Month**: Custom (unlimited)
- **Cost**: Custom pricing
- **Features**:
  - Unlimited requests
  - Dedicated support
  - SLA guarantees
  - Custom solutions

## Current Usage Tracking

The system tracks API quota in the logs:
```php
'api_quota_remaining' => $data['quota_remaining'] ?? 'unknown'
```

## How to Check Your Current Rate Limit

Run this command to test the API and see remaining quota:
```bash
php artisan currency:test-api
```

This will show:
- API connection status
- Available currencies
- Sample exchange rates
- **Remaining API quota** (if available in response)

## Rate Limit Best Practices

### 1. Caching Strategy
The system already implements caching to minimize API calls:
- Exchange rates are cached
- Rates only update when outdated
- Default cache duration: 24 hours

### 2. Update Frequency
Configure how often rates are updated in the Currency model:
```php
public function isRateOutdated()
{
    if (!$this->rate_updated_at) {
        return true;
    }
    
    // Consider rate outdated after 24 hours
    return $this->rate_updated_at->lt(now()->subHours(24));
}
```

### 3. Manual Updates
Update rates manually instead of automatic updates:
```bash
php artisan currency:update-rates
```

### 4. Scheduled Updates
Set up a cron job to update rates once per day:
```php
// In app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // Update currency rates once per day at 2 AM
    $schedule->command('currency:update-rates')
             ->dailyAt('02:00');
}
```

## Upgrading Your API Key

### Step 1: Get Your Own API Key
1. Visit https://www.exchangerate-api.com/
2. Sign up for a free account
3. Get your API key from the dashboard

### Step 2: Update Configuration
Add to your `.env` file:
```env
EXCHANGE_RATE_API_KEY=your_new_api_key_here
```

### Step 3: Test the New Key
```bash
php artisan currency:test-api
```

## Monitoring API Usage

### Check Logs
API usage is logged in `storage/logs/laravel.log`:
```
Exchange rates updated successfully
- currencies_updated: 10
- base_currency: AED
- api_quota_remaining: 1450
```

### Database Tracking
Exchange rate history is stored in `currency_exchange_history` table:
```sql
SELECT * FROM currency_exchange_history 
ORDER BY recorded_at DESC 
LIMIT 10;
```

## Error Handling

### Common Errors

1. **Quota Exceeded**
   - Error: "quota-reached"
   - Solution: Upgrade plan or wait for quota reset

2. **Invalid API Key**
   - Error: "invalid-key"
   - Solution: Check your API key in .env file

3. **Unsupported Currency**
   - Error: "unsupported-code"
   - Solution: Check supported currencies list

4. **Rate Limit Hit**
   - Error: Too many requests
   - Solution: Implement better caching or upgrade plan

## Alternative API Providers

If you need more requests, consider these alternatives:

1. **Fixer.io**
   - Free: 100 requests/month
   - Paid: Starting at $9.99/month

2. **Open Exchange Rates**
   - Free: 1,000 requests/month
   - Paid: Starting at $12/month

3. **CurrencyLayer**
   - Free: 100 requests/month
   - Paid: Starting at $9.99/month

## Recommendations

### For Development/Testing
- Use the default free key (1,500 requests/month)
- Enable aggressive caching
- Update rates once per day

### For Production (Low Traffic)
- Get your own free API key (1,500 requests/month)
- Update rates once or twice per day
- Monitor usage in logs

### For Production (High Traffic)
- Upgrade to Standard plan ($9.99/month for 100,000 requests)
- Update rates 2-4 times per day
- Implement monitoring and alerts

### For Enterprise
- Contact ExchangeRate-API for custom pricing
- Implement real-time rate updates
- Set up redundancy with backup API provider

## Current System Efficiency

With proper caching, your system should use approximately:
- **1 API call per currency per day** (with daily updates)
- **~10 currencies** = 10 calls/day
- **~300 calls/month** (well within free tier limit)

This means the free tier should be sufficient for most use cases!
