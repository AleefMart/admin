# Currency Conversion API Documentation

## Base URL
```
http://your-domain.com/api/v1
```

## API Endpoint: Convert Currency

### Endpoint
```
POST /api/v1/currencies/convert
```

### Description
Converts an amount from one currency to another using real-time exchange rates.

### Request Headers
```
Content-Type: application/json
Accept: application/json
```

### Request Parameters

| Parameter | Type | Required | Description | Example |
|-----------|------|----------|-------------|---------|
| `amount` | numeric | Yes | Amount to convert (must be >= 0) | `100` |
| `from_currency` | string | Yes | Source currency code (3 characters) | `AED` |
| `to_currency` | string | Yes | Target currency code (3 characters) | `BDT` |

### Request Example

```bash
curl -X POST "http://your-domain.com/api/v1/currencies/convert" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "amount": 100,
    "from_currency": "AED",
    "to_currency": "BDT"
  }'
```

### Success Response (200 OK)

```json
{
  "original_amount": 100,
  "from_currency": "AED",
  "to_currency": "BDT",
  "converted_amount": 2950.5,
  "formatted_amount": "BDT 2,950.50",
  "exchange_rate": 29.505
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `original_amount` | number | The original amount provided |
| `from_currency` | string | Source currency code |
| `to_currency` | string | Target currency code |
| `converted_amount` | number | Converted amount (raw number) |
| `formatted_amount` | string | Formatted amount with currency symbol |
| `exchange_rate` | number | Exchange rate used for conversion |

### Error Responses

#### 403 Forbidden - Validation Error
```json
{
  "errors": [
    {
      "code": "amount",
      "message": "The amount field is required."
    }
  ]
}
```

#### 500 Internal Server Error
```json
{
  "errors": [
    {
      "code": "conversion",
      "message": "Failed to convert currency"
    }
  ]
}
```

### Validation Rules

- `amount`: Must be numeric and >= 0
- `from_currency`: Must be exactly 3 characters (e.g., USD, EUR, AED)
- `to_currency`: Must be exactly 3 characters (e.g., BDT, INR, GBP)

---

## All Currency API Endpoints

### 1. Get All Active Currencies
```
GET /api/v1/currencies
```

**Response:**
```json
{
  "currencies": [
    {
      "id": 1,
      "currency_code": "AED",
      "currency_symbol": "د.إ",
      "exchange_rate": 1.0,
      "is_default": true
    },
    {
      "id": 2,
      "currency_code": "BDT",
      "currency_symbol": "৳",
      "exchange_rate": 29.505,
      "is_default": false
    }
  ],
  "default_currency": {
    "currency_code": "AED",
    "currency_symbol": "د.إ"
  },
  "total_count": 10
}
```

### 2. Get Exchange Rates
```
GET /api/v1/currencies/exchange-rates
```

**Response:**
```json
{
  "exchange_rates": {
    "AED": 1.0,
    "BDT": 29.505,
    "USD": 0.272,
    "EUR": 0.251,
    "GBP": 0.215
  },
  "base_currency": "AED",
  "last_updated": "2024-01-20T10:30:00.000000Z"
}
```

### 3. Convert Currency (Main Endpoint)
```
POST /api/v1/currencies/convert
```
See detailed documentation above.

### 4. Get Multi-Currency Prices
```
GET /api/v1/currencies/multi-price?amount=100&base_currency=AED&target_currencies[]=BDT&target_currencies[]=USD
```

**Response:**
```json
{
  "base_amount": 100,
  "base_currency": "AED",
  "converted_prices": {
    "BDT": {
      "amount": 2950.5,
      "formatted": "৳ 2,950.50"
    },
    "USD": {
      "amount": 27.2,
      "formatted": "$ 27.20"
    }
  }
}
```

### 5. Get Supported Payment Methods
```
GET /api/v1/currencies/payment-methods/{currency_code}
```

**Example:**
```
GET /api/v1/currencies/payment-methods/BDT
```

**Response:**
```json
{
  "currency_code": "BDT",
  "supported_payment_methods": [
    "cash_on_delivery",
    "digital_payment",
    "wallet"
  ],
  "total_methods": 3
}
```

### 6. Get Currency Suggestion (Based on Location)
```
POST /api/v1/currencies/suggest
```

**Request:**
```json
{
  "latitude": 23.8103,
  "longitude": 90.4125,
  "ip_address": "103.92.84.1",
  "timezone": "Asia/Dhaka"
}
```

**Response:**
```json
{
  "current_currency": {
    "currency_code": "AED",
    "currency_symbol": "د.إ"
  },
  "suggested_currency": {
    "currency_code": "BDT",
    "currency_symbol": "৳"
  },
  "should_suggest": true,
  "reason": "location_based",
  "location_info": {
    "country": "Bangladesh",
    "country_code": "BD"
  },
  "message": "We noticed you're in Bangladesh. Would you like to switch to BDT (৳)?"
}
```

### 7. Convert Points to Currency
```
POST /api/v1/currencies/convert-points
```

**Request:**
```json
{
  "points": 1000,
  "target_currency": "BDT",
  "guest_id": "guest_123"
}
```

**Response:**
```json
{
  "points": 1000,
  "point_value": 0.01,
  "base_amount": 10,
  "base_currency": "AED",
  "target_currency": "BDT",
  "converted_amount": 295.05,
  "formatted_amount": "৳ 295.05",
  "exchange_rate": 29.505
}
```

### 8. Get Currency Analytics
```
GET /api/v1/currencies/analytics?days=30
```

**Response:**
```json
{
  "overview": {
    "total_currencies": 10,
    "active_currencies": 8,
    "default_currency": {
      "currency_code": "AED"
    },
    "last_rate_update": "2024-01-20T10:30:00.000000Z"
  },
  "exchange_rates": {
    "AED": 1.0,
    "BDT": 29.505
  },
  "volatility_scores": {
    "BDT": 0.05,
    "USD": 0.02
  },
  "performance": {},
  "trends": {}
}
```

---

## Authenticated User Endpoints

### 9. Get User Currency Preference
```
GET /api/v1/customer/currency/preference
Authorization: Bearer {token}
```

**Response:**
```json
{
  "currency": {
    "currency_code": "BDT",
    "currency_symbol": "৳",
    "exchange_rate": 29.505
  },
  "is_default": false
}
```

### 10. Set User Currency Preference
```
POST /api/v1/customer/currency/preference
Authorization: Bearer {token}
```

**Request:**
```json
{
  "currency_code": "BDT"
}
```

**Response:**
```json
{
  "message": "Currency preference updated successfully",
  "currency": {
    "currency_code": "BDT",
    "currency_symbol": "৳",
    "exchange_rate": 29.505
  }
}
```

---

## Supported Currency Codes

Common currencies supported:

| Code | Currency | Symbol |
|------|----------|--------|
| AED | UAE Dirham | د.إ |
| BDT | Bangladeshi Taka | ৳ |
| USD | US Dollar | $ |
| EUR | Euro | € |
| GBP | British Pound | £ |
| INR | Indian Rupee | ₹ |
| SAR | Saudi Riyal | ﷼ |
| KWD | Kuwaiti Dinar | د.ك |
| OMR | Omani Rial | ﷼ |
| QAR | Qatari Riyal | ﷼ |

Total: 161 currencies supported

---

## Testing the API

### Using cURL

```bash
# Convert 100 AED to BDT
curl -X POST "http://localhost:8000/api/v1/currencies/convert" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 100,
    "from_currency": "AED",
    "to_currency": "BDT"
  }'
```

### Using Postman

1. Create a new POST request
2. URL: `http://your-domain.com/api/v1/currencies/convert`
3. Headers:
   - `Content-Type: application/json`
   - `Accept: application/json`
4. Body (raw JSON):
```json
{
  "amount": 100,
  "from_currency": "AED",
  "to_currency": "BDT"
}
```

### Using JavaScript (Fetch API)

```javascript
fetch('http://your-domain.com/api/v1/currencies/convert', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  },
  body: JSON.stringify({
    amount: 100,
    from_currency: 'AED',
    to_currency: 'BDT'
  })
})
.then(response => response.json())
.then(data => {
  console.log('Converted Amount:', data.converted_amount);
  console.log('Formatted:', data.formatted_amount);
})
.catch(error => console.error('Error:', error));
```

### Using PHP (Laravel HTTP Client)

```php
use Illuminate\Support\Facades\Http;

$response = Http::post('http://your-domain.com/api/v1/currencies/convert', [
    'amount' => 100,
    'from_currency' => 'AED',
    'to_currency' => 'BDT'
]);

$data = $response->json();
echo "Converted: " . $data['formatted_amount'];
```

---

## Rate Limiting

- **Default Limit**: 600 requests per minute per IP
- **Authenticated Users**: Higher limits may apply
- **Rate Limit Headers**:
  - `X-RateLimit-Limit`: Maximum requests allowed
  - `X-RateLimit-Remaining`: Remaining requests
  - `Retry-After`: Seconds until rate limit resets

---

## Best Practices

1. **Cache Results**: Cache conversion results for frequently used currency pairs
2. **Batch Requests**: Use multi-price endpoint for multiple conversions
3. **Handle Errors**: Always implement proper error handling
4. **Use HTTPS**: Always use HTTPS in production
5. **Monitor Usage**: Track API usage to avoid rate limits

---

## Common Use Cases

### 1. E-commerce Product Pricing
```javascript
// Convert product price to user's currency
const productPrice = 100; // AED
const userCurrency = 'BDT';

const response = await convertCurrency(productPrice, 'AED', userCurrency);
displayPrice(response.formatted_amount);
```

### 2. Multi-Currency Checkout
```javascript
// Show price in multiple currencies
const checkoutAmount = 500; // AED
const currencies = ['BDT', 'USD', 'EUR'];

const prices = await getMultiCurrencyPrice(checkoutAmount, 'AED', currencies);
displayPriceOptions(prices);
```

### 3. Currency Switcher
```javascript
// Allow user to switch currency
async function switchCurrency(newCurrency) {
  await setUserCurrency(newCurrency);
  refreshPrices();
}
```

---

## Support

For API support or questions:
- **Documentation**: This file
- **API Status**: Check `storage/logs/laravel.log`
- **Test Command**: `php artisan currency:test-api`

---

**Last Updated**: 2024-01-20
**API Version**: v1
**Controller**: `App\Http\Controllers\Api\V1\CurrencyController`
