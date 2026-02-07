# Multi-Currency API - Quick Reference

## 🚀 Quick Start

**Base URL:** `https://your-domain.com/api/v1`

## 📋 All Endpoints

| # | Method | Endpoint | Auth | Description |
|---|--------|----------|------|-------------|
| 1 | GET | `/currencies` | No | Get all active currencies |
| 2 | GET | `/currencies/exchange-rates` | No | Get exchange rates |
| 3 | POST | `/currencies/convert` | No | Convert between currencies |
| 4 | GET | `/currencies/multi-price` | No | Get price in multiple currencies |
| 5 | GET | `/customer/currency/preference` | Yes | Get user's currency |
| 6 | POST | `/customer/currency/preference` | Yes | Set user's currency |
| 7 | POST | `/currencies/suggest` | Optional | Get currency suggestion |
| 8 | POST | `/currencies/convert-points` | Yes | Convert points to currency |
| 9 | GET | `/currencies/analytics` | No | Get currency analytics |
| 10 | GET | `/currencies/payment-methods/{code}` | No | Get payment methods |

## 🔥 Most Used Endpoints

### 1. Get All Currencies
```bash
GET /api/v1/currencies
```
**Response:** List of all active currencies with exchange rates

### 2. Convert Currency
```bash
POST /api/v1/currencies/convert
{
  "amount": 100,
  "from_currency": "AED",
  "to_currency": "BDT"
}
```
**Response:** Converted amount (8,500 BDT)

### 3. Set User Currency
```bash
POST /api/v1/customer/currency/preference
Authorization: Bearer {token}
{
  "currency_code": "BDT"
}
```
**Response:** Success message

### 4. Get Currency Suggestion
```bash
POST /api/v1/currencies/suggest
{
  "latitude": 23.8103,
  "longitude": 90.4125
}
```
**Response:** Suggested currency based on location

## 💡 Common Use Cases

### Use Case 1: Display Product Price in User's Currency
```javascript
// 1. Get user's preferred currency
const userCurrency = await getUserCurrency();

// 2. Convert product price
const converted = await convertCurrency(
  productPrice,
  'AED',
  userCurrency.currency_code
);

// 3. Display
console.log(`Price: ${converted.formatted_amount}`);
```

### Use Case 2: Currency Selector in App
```javascript
// 1. Get all currencies
const currencies = await getCurrencies();

// 2. Show in dropdown
currencies.forEach(currency => {
  dropdown.add({
    value: currency.currency_code,
    label: `${currency.currency_symbol} ${currency.currency_code}`
  });
});

// 3. On selection, save preference
await setUserCurrency(selectedCode);
```

### Use Case 3: Auto-Detect User Currency
```javascript
// 1. Get user's location
const location = await getCurrentLocation();

// 2. Get currency suggestion
const suggestion = await getCurrencySuggestion(
  location.latitude,
  location.longitude
);

// 3. Show prompt if different
if (suggestion.should_suggest) {
  showPrompt(suggestion.message);
}
```

## 🔐 Authentication

**For authenticated endpoints:**
```
Authorization: Bearer {your_token}
```

**For guest users:**
```json
{
  "guest_id": "guest_12345"
}
```

## ⚡ Quick Examples

### JavaScript/Fetch
```javascript
// Get currencies
const response = await fetch('/api/v1/currencies');
const data = await response.json();
console.log(data.currencies);

// Convert currency
const converted = await fetch('/api/v1/currencies/convert', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    amount: 100,
    from_currency: 'AED',
    to_currency: 'BDT'
  })
});
const result = await converted.json();
console.log(result.formatted_amount); // "৳ 8,500"
```

### cURL
```bash
# Get currencies
curl https://your-domain.com/api/v1/currencies

# Convert currency
curl -X POST https://your-domain.com/api/v1/currencies/convert \
  -H "Content-Type: application/json" \
  -d '{"amount":100,"from_currency":"AED","to_currency":"BDT"}'

# Set user currency
curl -X POST https://your-domain.com/api/v1/customer/currency/preference \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"currency_code":"BDT"}'
```

## 📊 Response Format

### Success Response
```json
{
  "data": { ... },
  "message": "Success"
}
```

### Error Response
```json
{
  "errors": [
    {
      "code": "field_name",
      "message": "Error message"
    }
  ]
}
```

## 🎯 Exchange Rates

**Base Currency:** AED (UAE Dirham)

| Currency | Code | Rate | Example |
|----------|------|------|---------|
| UAE Dirham | AED | 1.0000 | 100 AED = 100 AED |
| Bangladeshi Taka | BDT | 85.0000 | 100 AED = 8,500 BDT |
| Pakistani Rupee | PKR | 170.0000 | 100 AED = 17,000 PKR |
| US Dollar | USD | 3.6700 | 100 AED = 27.25 USD |

## 🔄 Conversion Formula

```
Converted Amount = (Amount / From Rate) * To Rate
```

**Example:** Convert 100 AED to BDT
```
Base = 100 / 1.0 = 100
BDT = 100 * 85.0 = 8,500 BDT
```

## 📱 Mobile Integration

### Flutter
```dart
final response = await http.get(Uri.parse('$baseUrl/api/v1/currencies'));
final currencies = json.decode(response.body)['currencies'];
```

### React Native
```javascript
const response = await fetch(`${BASE_URL}/api/v1/currencies`);
const { currencies } = await response.json();
```

### Swift (iOS)
```swift
let url = URL(string: "\(baseURL)/api/v1/currencies")!
let (data, _) = try await URLSession.shared.data(from: url)
let currencies = try JSONDecoder().decode(CurrencyResponse.self, from: data)
```

### Kotlin (Android)
```kotlin
val response = client.get("$baseUrl/api/v1/currencies")
val currencies = response.body<CurrencyResponse>().currencies
```

## ⚠️ Important Notes

1. **Always cache currencies** - They don't change frequently
2. **Update exchange rates** - Refresh every 24 hours
3. **Handle errors gracefully** - Show fallback currency
4. **Use formatted amounts** - For display to users
5. **Store user preference** - Save selected currency

## 🐛 Troubleshooting

**Problem:** "Currency not found"
- **Solution:** Check currency code is 3 letters (e.g., "BDT" not "BD")

**Problem:** "Failed to convert"
- **Solution:** Ensure both currencies are active

**Problem:** "Unauthorized"
- **Solution:** Include Bearer token in Authorization header

## 📚 Full Documentation

For complete API documentation, see:
- **MULTI_CURRENCY_API_DOCUMENTATION.md** - Full API docs
- **CURRENCY_CONVERSION_GUIDE.md** - Implementation guide

---

**Quick Help:** For any issues, check the full documentation or contact support.
