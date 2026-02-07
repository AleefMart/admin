# Multi-Currency API Documentation

## Base URL
```
https://your-domain.com/api/v1
```

## Authentication
Most endpoints require authentication via Bearer token:
```
Authorization: Bearer {your_token}
```

---

## 📋 API Endpoints Overview

### Public Endpoints (No Auth Required)
1. **GET** `/currencies` - Get all active currencies
2. **GET** `/currencies/exchange-rates` - Get exchange rates
3. **POST** `/currencies/convert` - Convert between currencies
4. **GET** `/currencies/multi-price` - Get price in multiple currencies

### User Endpoints (Auth Required)
5. **GET** `/customer/currency/preference` - Get user's currency preference
6. **POST** `/customer/currency/preference` - Set user's currency preference
7. **POST** `/currencies/suggest` - Get currency suggestion based on location
8. **POST** `/currencies/convert-points` - Convert loyalty points to currency

### Analytics Endpoints
9. **GET** `/currencies/analytics` - Get currency analytics data
10. **GET** `/currencies/payment-methods/{currency_code}` - Get supported payment methods

---

## 📖 Detailed API Documentation

### 1. Get All Active Currencies

**Endpoint:** `GET /api/v1/currencies`

**Description:** Retrieve all active currencies with their details.

**Request:**
```http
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
      "country": "UAE",
      "exchange_rate": 1.0000,
      "decimal_places": 2,
      "is_active": true,
      "is_default": true,
      "is_cryptocurrency": false
    },
    {
      "id": 2,
      "currency_code": "BDT",
      "currency_symbol": "৳",
      "country": "Bangladesh",
      "exchange_rate": 85.0000,
      "decimal_places": 2,
      "is_active": true,
      "is_default": false,
      "is_cryptocurrency": false
    }
  ],
  "default_currency": {
    "currency_code": "AED",
    "currency_symbol": "د.إ",
    "exchange_rate": 1.0000
  },
  "total_count": 42
}
```

---

### 2. Get Exchange Rates

**Endpoint:** `GET /api/v1/currencies/exchange-rates`

**Description:** Get current exchange rates for all active currencies.

**Request:**
```http
GET /api/v1/currencies/exchange-rates
```

**Response:**
```json
{
  "exchange_rates": {
    "AED": 1.0000,
    "BDT": 85.0000,
    "PKR": 170.0000,
    "USD": 3.6700,
    "EUR": 0.8500
  },
  "base_currency": "AED",
  "last_updated": "2026-02-05T10:30:00.000000Z"
}
```

---

### 3. Convert Currency

**Endpoint:** `POST /api/v1/currencies/convert`

**Description:** Convert an amount from one currency to another.

**Request:**
```http
POST /api/v1/currencies/convert
Content-Type: application/json

{
  "amount": 100,
  "from_currency": "AED",
  "to_currency": "BDT"
}
```

**Validation Rules:**
- `amount`: required, numeric, min:0
- `from_currency`: required, string, size:3
- `to_currency`: required, string, size:3

**Response:**
```json
{
  "original_amount": 100,
  "from_currency": "AED",
  "to_currency": "BDT",
  "converted_amount": 8500,
  "formatted_amount": "৳ 8,500",
  "exchange_rate": 85.0000
}
```

**Example Usage:**
```javascript
// JavaScript/Axios
const response = await axios.post('/api/v1/currencies/convert', {
  amount: 100,
  from_currency: 'AED',
  to_currency: 'BDT'
});

console.log(response.data.formatted_amount); // "৳ 8,500"
```

---

### 4. Get Multi-Currency Prices

**Endpoint:** `GET /api/v1/currencies/multi-price`

**Description:** Get a price converted to multiple currencies at once.

**Request:**
```http
GET /api/v1/currencies/multi-price?amount=100&base_currency=AED&target_currencies[]=BDT&target_currencies[]=USD&target_currencies[]=PKR
```

**Query Parameters:**
- `amount`: required, numeric, min:0
- `base_currency`: required, string, size:3
- `target_currencies[]`: optional, array of currency codes

**Response:**
```json
{
  "base_amount": 100,
  "base_currency": "AED",
  "converted_prices": {
    "BDT": {
      "amount": 8500,
      "formatted": "৳ 8,500",
      "exchange_rate": 85.0000
    },
    "USD": {
      "amount": 27.25,
      "formatted": "$ 27.25",
      "exchange_rate": 0.2725
    },
    "PKR": {
      "amount": 17000,
      "formatted": "₨ 17,000",
      "exchange_rate": 170.0000
    }
  }
}
```

---

### 5. Get User Currency Preference

**Endpoint:** `GET /api/v1/customer/currency/preference`

**Description:** Get the user's saved currency preference.

**Authentication:** Required (Bearer token) or guest_id

**Request:**
```http
GET /api/v1/customer/currency/preference
Authorization: Bearer {token}

# OR for guests
GET /api/v1/customer/currency/preference?guest_id={guest_id}
```

**Response:**
```json
{
  "currency": {
    "currency_code": "BDT",
    "currency_symbol": "৳",
    "country": "Bangladesh",
    "exchange_rate": 85.0000,
    "decimal_places": 2
  },
  "is_default": false
}
```

---

### 6. Set User Currency Preference

**Endpoint:** `POST /api/v1/customer/currency/preference`

**Description:** Save user's preferred currency.

**Authentication:** Required (Bearer token) or guest_id

**Request:**
```http
POST /api/v1/customer/currency/preference
Authorization: Bearer {token}
Content-Type: application/json

{
  "currency_code": "BDT"
}

# OR for guests
{
  "currency_code": "BDT",
  "guest_id": "guest_12345"
}
```

**Validation Rules:**
- `currency_code`: required, string, size:3, must exist in currencies table
- `guest_id`: required if not authenticated

**Response:**
```json
{
  "message": "Currency preference updated successfully",
  "currency": {
    "currency_code": "BDT",
    "currency_symbol": "৳",
    "country": "Bangladesh",
    "exchange_rate": 85.0000
  }
}
```

---

### 7. Get Currency Suggestion

**Endpoint:** `POST /api/v1/currencies/suggest`

**Description:** Get currency suggestion based on user's location.

**Request:**
```http
POST /api/v1/currencies/suggest
Content-Type: application/json

{
  "latitude": 23.8103,
  "longitude": 90.4125,
  "ip_address": "103.15.200.100",
  "timezone": "Asia/Dhaka",
  "guest_id": "guest_12345"
}
```

**Parameters:**
- `latitude`: optional, numeric, between:-90,90
- `longitude`: optional, numeric, between:-180,180
- `ip_address`: optional, IP address
- `timezone`: optional, string
- `guest_id`: optional for authenticated users

**Response:**
```json
{
  "current_currency": {
    "currency_code": "AED",
    "currency_symbol": "د.إ"
  },
  "suggested_currency": {
    "currency_code": "BDT",
    "currency_symbol": "৳",
    "country": "Bangladesh"
  },
  "should_suggest": true,
  "reason": "location_based",
  "location_info": {
    "country": "Bangladesh",
    "country_code": "BD",
    "city": "Dhaka",
    "timezone": "Asia/Dhaka"
  },
  "message": "We noticed you're in Bangladesh. Would you like to switch to BDT (৳)?"
}
```

---

### 8. Convert Points to Currency

**Endpoint:** `POST /api/v1/currencies/convert-points`

**Description:** Convert loyalty points to currency value.

**Authentication:** Required (Bearer token) or guest_id

**Request:**
```http
POST /api/v1/currencies/convert-points
Authorization: Bearer {token}
Content-Type: application/json

{
  "points": 1000,
  "target_currency": "BDT"
}

# OR for guests
{
  "points": 1000,
  "target_currency": "BDT",
  "guest_id": "guest_12345"
}
```

**Validation Rules:**
- `points`: required, numeric, min:1
- `target_currency`: required, string, size:3, must exist
- `guest_id`: required if not authenticated

**Response:**
```json
{
  "points": 1000,
  "point_value": 0.01,
  "base_amount": 10,
  "base_currency": "AED",
  "target_currency": "BDT",
  "converted_amount": 850,
  "formatted_amount": "৳ 850",
  "exchange_rate": 85.0000
}
```

---

### 9. Get Currency Analytics

**Endpoint:** `GET /api/v1/currencies/analytics`

**Description:** Get comprehensive currency analytics data.

**Request:**
```http
GET /api/v1/currencies/analytics?days=30
```

**Query Parameters:**
- `days`: optional, number of days for historical data (default: 30)

**Response:**
```json
{
  "overview": {
    "total_currencies": 42,
    "active_currencies": 40,
    "default_currency": {
      "currency_code": "AED",
      "currency_symbol": "د.إ"
    },
    "last_rate_update": "2026-02-05T10:00:00.000000Z"
  },
  "exchange_rates": {
    "AED": 1.0000,
    "BDT": 85.0000,
    "USD": 3.6700
  },
  "volatility_scores": {
    "BDT": 0.02,
    "USD": 0.01,
    "EUR": 0.015
  },
  "performance": {
    "BDT": {
      "change_percent": 2.5,
      "trend": "up",
      "high": 86.5,
      "low": 84.0
    }
  },
  "trends": {
    "BDT": [
      {
        "date": "2026-02-05",
        "rate": 85.0000
      },
      {
        "date": "2026-02-04",
        "rate": 84.5000
      }
    ]
  }
}
```

---

### 10. Get Supported Payment Methods

**Endpoint:** `GET /api/v1/currencies/payment-methods/{currency_code}`

**Description:** Get payment methods supported for a specific currency.

**Request:**
```http
GET /api/v1/currencies/payment-methods/BDT
```

**Response:**
```json
{
  "currency_code": "BDT",
  "supported_payment_methods": [
    {
      "method": "card",
      "name": "Credit/Debit Card",
      "supported": true,
      "providers": ["Stripe", "PayPal"]
    },
    {
      "method": "wallet",
      "name": "Digital Wallet",
      "supported": true,
      "providers": ["bKash", "Nagad", "Rocket"]
    },
    {
      "method": "bank_transfer",
      "name": "Bank Transfer",
      "supported": true
    },
    {
      "method": "cash_on_delivery",
      "name": "Cash on Delivery",
      "supported": true
    }
  ],
  "total_methods": 4
}
```

---

## 🔐 Error Responses

All endpoints return consistent error responses:

### Validation Error (403)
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

### Server Error (500)
```json
{
  "errors": [
    {
      "code": "currency",
      "message": "Failed to fetch currencies"
    }
  ]
}
```

### Not Found (404)
```json
{
  "errors": [
    {
      "code": "currency_code",
      "message": "Currency not found"
    }
  ]
}
```

---

## 📱 Mobile App Integration Examples

### Flutter/Dart Example
```dart
// Get all currencies
Future<List<Currency>> getCurrencies() async {
  final response = await http.get(
    Uri.parse('$baseUrl/api/v1/currencies'),
  );
  
  if (response.statusCode == 200) {
    final data = json.decode(response.body);
    return (data['currencies'] as List)
        .map((c) => Currency.fromJson(c))
        .toList();
  }
  throw Exception('Failed to load currencies');
}

// Convert currency
Future<double> convertCurrency(
  double amount,
  String from,
  String to,
) async {
  final response = await http.post(
    Uri.parse('$baseUrl/api/v1/currencies/convert'),
    headers: {'Content-Type': 'application/json'},
    body: json.encode({
      'amount': amount,
      'from_currency': from,
      'to_currency': to,
    }),
  );
  
  if (response.statusCode == 200) {
    final data = json.decode(response.body);
    return data['converted_amount'];
  }
  throw Exception('Failed to convert currency');
}

// Set user currency preference
Future<void> setUserCurrency(String currencyCode) async {
  final prefs = await SharedPreferences.getInstance();
  final token = prefs.getString('auth_token');
  
  final response = await http.post(
    Uri.parse('$baseUrl/api/v1/customer/currency/preference'),
    headers: {
      'Content-Type': 'application/json',
      'Authorization': 'Bearer $token',
    },
    body: json.encode({'currency_code': currencyCode}),
  );
  
  if (response.statusCode == 200) {
    print('Currency preference updated');
  }
}
```

### React Native Example
```javascript
// Get all currencies
const getCurrencies = async () => {
  try {
    const response = await fetch(`${BASE_URL}/api/v1/currencies`);
    const data = await response.json();
    return data.currencies;
  } catch (error) {
    console.error('Error fetching currencies:', error);
  }
};

// Convert currency
const convertCurrency = async (amount, from, to) => {
  try {
    const response = await fetch(`${BASE_URL}/api/v1/currencies/convert`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        amount,
        from_currency: from,
        to_currency: to,
      }),
    });
    const data = await response.json();
    return data.converted_amount;
  } catch (error) {
    console.error('Error converting currency:', error);
  }
};

// Set user currency preference
const setUserCurrency = async (currencyCode, token) => {
  try {
    const response = await fetch(
      `${BASE_URL}/api/v1/customer/currency/preference`,
      {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`,
        },
        body: JSON.stringify({ currency_code: currencyCode }),
      }
    );
    const data = await response.json();
    console.log('Currency updated:', data.message);
  } catch (error) {
    console.error('Error setting currency:', error);
  }
};
```

---

## 🧪 Testing with Postman/cURL

### Get Currencies
```bash
curl -X GET "https://your-domain.com/api/v1/currencies"
```

### Convert Currency
```bash
curl -X POST "https://your-domain.com/api/v1/currencies/convert" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 100,
    "from_currency": "AED",
    "to_currency": "BDT"
  }'
```

### Set User Currency (Authenticated)
```bash
curl -X POST "https://your-domain.com/api/v1/customer/currency/preference" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "currency_code": "BDT"
  }'
```

### Get Currency Suggestion
```bash
curl -X POST "https://your-domain.com/api/v1/currencies/suggest" \
  -H "Content-Type: application/json" \
  -d '{
    "latitude": 23.8103,
    "longitude": 90.4125,
    "guest_id": "guest_12345"
  }'
```

---

## 📊 Rate Limiting

- **Public endpoints**: 60 requests per minute
- **Authenticated endpoints**: 120 requests per minute
- **Analytics endpoints**: 30 requests per minute

---

## 🔄 Webhooks (Future Feature)

Coming soon: Webhook notifications for:
- Exchange rate updates
- Currency activation/deactivation
- User currency preference changes

---

## 📞 Support

For API support, contact:
- Email: api-support@your-domain.com
- Documentation: https://docs.your-domain.com/api

---

**Last Updated:** February 5, 2026
**API Version:** v1
**Base Currency:** AED (UAE Dirham)
