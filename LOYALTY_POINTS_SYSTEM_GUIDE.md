# Loyalty Points System - Complete Guide

## 📋 Overview

The loyalty points system rewards customers for various actions they perform on the platform. Customers earn points and can convert them to wallet balance or use them for discounts.

---

## 🎯 How It Works

### Basic Flow:
```
Customer Action → Earn Points → Accumulate Balance → Convert to Money/Discount
```

### Example:
1. Customer places an order worth **100 AED**
2. Earns **10 loyalty points** (based on settings)
3. Points accumulate in their account
4. Can convert **100 points = 1 AED** (based on exchange rate)
5. Use converted amount for next purchase

---

## 💰 Earning Points

### Ways to Earn Points:

| Action | Transaction Type | Description |
|--------|-----------------|-------------|
| **Place Order** | `shopping_rewards` | Earn points on every order |
| **Sign Up** | `signup_action` | One-time bonus for new users |
| **Write Review** | `review_action` | Points for reviewing products |
| **Rate Product** | `rating_action` | Points for rating items |
| **Add to Wishlist (Store)** | `store_wish_action` | Points for wishlisting stores |
| **Add to Wishlist (Product)** | `product_wish_action` | Points for wishlisting products |
| **View Product** | `product_view_action` | Points for viewing products |
| **Subscribe Newsletter** | `news_subs_action` | Points for newsletter subscription |
| **Cashback Reward** | `cashback_reward` | Cashback converted to points |
| **Referral Purchase** | `purchase_refer` | Points when referred user makes purchase |
| **Store Referral** | `store_refer_earn` | Points for referring stores |
| **Product Affiliate** | `product_affiliate` | Affiliate commission as points |
| **Pro Account Bonus** | `pro_bonuses` | Bonus for upgrading to pro |
| **Deposit Coins** | `deposit_coin` | Direct purchase of points |

---

## ⚙️ System Configuration

### Business Settings:

#### 1. **Loyalty Point Status**
- **Key:** `loyalty_point_status`
- **Values:** `0` (Disabled) or `1` (Enabled)
- **Description:** Master switch for loyalty points system

#### 2. **Exchange Rate**
- **Key:** `loyalty_point_exchange_rate`
- **Default:** `100` (100 points = 1 currency unit)
- **Description:** How many points equal 1 unit of base currency
- **Example:** 
  - If rate = 100: **100 points = 1 AED**
  - If rate = 50: **50 points = 1 AED**

#### 3. **Item Purchase Points**
- **Key:** `loyalty_point_item_purchase_point`
- **Default:** `1.0`
- **Description:** Points earned per currency unit spent
- **Example:**
  - If value = 1.0: Spend **100 AED** → Earn **100 points**
  - If value = 0.5: Spend **100 AED** → Earn **50 points**

#### 4. **Minimum Points**
- **Key:** `loyalty_point_minimum_point`
- **Default:** `100`
- **Description:** Minimum points required to convert to wallet

#### 5. **Daily Coin Limit**
- **Key:** `daily_coin_limit`
- **Default:** `1000`
- **Description:** Maximum points a user can earn per day from website actions

---

## 📊 Point Calculation Examples

### Example 1: Order Purchase
**Settings:**
- Exchange Rate: 100 points = 1 AED
- Item Purchase Point: 1.0

**Scenario:**
- Customer orders: **250 AED**
- Points earned: **250 × 1.0 = 250 points**
- Wallet value: **250 ÷ 100 = 2.50 AED**

### Example 2: Different Exchange Rate
**Settings:**
- Exchange Rate: 50 points = 1 AED
- Item Purchase Point: 2.0

**Scenario:**
- Customer orders: **100 AED**
- Points earned: **100 × 2.0 = 200 points**
- Wallet value: **200 ÷ 50 = 4.00 AED**

### Example 3: Website Actions
**Settings:**
- Signup Bonus: 50 points
- Review Bonus: 10 points
- Product View: 1 point
- Daily Limit: 1000 points

**Scenario:**
- New user signs up: **+50 points**
- Views 20 products: **+20 points** (1 per view)
- Writes 3 reviews: **+30 points** (10 per review)
- **Total: 100 points**

---

## 🗄️ Database Structure

### Table: `loyalty_point_transactions`

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `user_id` | bigint | Customer ID |
| `transaction_id` | uuid | Unique transaction ID |
| `reference` | string | Reference type (order_id, etc.) |
| `transaction_type` | string | Type of transaction (see enum) |
| `credit` | decimal | Points added |
| `debit` | decimal | Points deducted |
| `balance` | decimal | Balance after transaction |
| `status` | boolean | 0=Pending, 1=Completed |
| `payload` | json | Additional data |
| `created_at` | timestamp | Transaction time |
| `updated_at` | timestamp | Last update |

### Table: `users` (Relevant Columns)

| Column | Type | Description |
|--------|------|-------------|
| `loyalty_point` | decimal | Current point balance |
| `wallet_balance` | decimal | Wallet balance in currency |

### Table: `coin_setups`

| Column | Type | Description |
|--------|------|-------------|
| `action` | string | Action type (signup_action, etc.) |
| `value` | decimal | Points awarded for action |

---

## 🔄 Point Flow

### 1. Earning Points (Order)

```php
// When order is placed
$orderAmount = 100; // AED
$itemPurchasePoint = 1.0; // From settings
$pointsEarned = $orderAmount * $itemPurchasePoint;

// Create transaction
LoyaltyPointTransaction::create([
    'user_id' => $userId,
    'transaction_type' => 'shopping_rewards',
    'credit' => $pointsEarned, // 100 points
    'debit' => 0,
    'balance' => $user->loyalty_point + $pointsEarned,
    'status' => 1, // Immediately credited
    'reference' => $orderId
]);

// Update user balance
$user->loyalty_point += $pointsEarned;
$user->save();
```

### 2. Converting Points to Wallet

```php
// User wants to convert 1000 points
$points = 1000;
$exchangeRate = 100; // 100 points = 1 AED
$walletAmount = $points / $exchangeRate; // 10 AED

// Deduct points
LoyaltyPointTransaction::create([
    'user_id' => $userId,
    'transaction_type' => 'point_to_wallet',
    'credit' => 0,
    'debit' => $points,
    'balance' => $user->loyalty_point - $points,
    'status' => 1
]);

// Add to wallet
$user->loyalty_point -= $points;
$user->wallet_balance += $walletAmount;
$user->save();
```

### 3. Website Actions (Daily Limit)

```php
// Check daily limit
$todayPoints = LoyaltyPointTransaction::where('user_id', $userId)
    ->whereIn('transaction_type', ['signup_action', 'product_view_action', ...])
    ->whereDate('created_at', today())
    ->sum('credit');

$dailyLimit = 1000; // From settings

if ($todayPoints < $dailyLimit) {
    // Award points for action
    $actionPoints = 10; // From coin_setups table
    
    if (($todayPoints + $actionPoints) <= $dailyLimit) {
        // Credit points
        // ...
    }
}
```

---

## 🎮 User Journey

### New Customer Journey:

1. **Sign Up**
   - Earns: **50 points** (signup bonus)
   - Balance: **50 points**

2. **Browse Products**
   - Views 10 products
   - Earns: **10 points** (1 per view)
   - Balance: **60 points**

3. **Add to Wishlist**
   - Adds 3 products to wishlist
   - Earns: **15 points** (5 per wishlist)
   - Balance: **75 points**

4. **Place First Order**
   - Order amount: **200 AED**
   - Earns: **200 points** (1 point per AED)
   - Balance: **275 points**

5. **Write Review**
   - Reviews 2 products
   - Earns: **20 points** (10 per review)
   - Balance: **295 points**

6. **Convert to Wallet**
   - Converts **200 points**
   - Gets: **2 AED** in wallet (rate: 100:1)
   - Remaining: **95 points**

---

## 📱 API Integration

### Get User Points Balance

```http
GET /api/v1/customer/info
Authorization: Bearer {token}
```

**Response:**
```json
{
  "id": 123,
  "name": "John Doe",
  "loyalty_point": 295.50,
  "wallet_balance": 10.00
}
```

### Get Points Transaction History

```http
GET /api/v1/customer/wallet/transactions?type=loyalty_point
Authorization: Bearer {token}
```

**Response:**
```json
{
  "transactions": [
    {
      "transaction_id": "uuid-123",
      "transaction_type": "shopping_rewards",
      "credit": 100.00,
      "debit": 0.00,
      "balance": 295.50,
      "reference": "order_456",
      "created_at": "2026-02-05T10:30:00Z"
    }
  ]
}
```

### Convert Points to Wallet

```http
POST /api/v1/customer/loyalty-point/convert
Authorization: Bearer {token}
Content-Type: application/json

{
  "points": 200
}
```

**Response:**
```json
{
  "message": "Points converted successfully",
  "points_deducted": 200,
  "wallet_amount_added": 2.00,
  "remaining_points": 95.50,
  "new_wallet_balance": 12.00
}
```

### Convert Points to Currency (Multi-Currency)

```http
POST /api/v1/currencies/convert-points
Authorization: Bearer {token}
Content-Type: application/json

{
  "points": 1000,
  "target_currency": "BDT"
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
  "converted_amount": 850,
  "formatted_amount": "৳ 850"
}
```

---

## 🎨 Admin Panel Configuration

### Location: Admin → Customer → Settings → Loyalty Points

**Settings Available:**

1. **Enable/Disable Loyalty Points**
   - Toggle switch to activate system

2. **Exchange Rate**
   - Input: Number of points = 1 currency unit
   - Example: 100 (means 100 points = 1 AED)

3. **Item Purchase Points**
   - Input: Points per currency unit spent
   - Example: 1.0 (means 1 point per 1 AED spent)

4. **Minimum Points for Conversion**
   - Input: Minimum points required to convert
   - Example: 100 (user needs at least 100 points)

5. **Daily Coin Limit**
   - Input: Maximum points per day from actions
   - Example: 1000 points

### Action Points Configuration

**Location:** Admin → Coin Setup

Configure points for each action:
- Signup: 50 points
- Product View: 1 point
- Product Wishlist: 5 points
- Store Wishlist: 10 points
- Review: 10 points
- Rating: 5 points

---

## 🔐 Security & Validation

### Fraud Prevention:

1. **Daily Limits**
   - Prevents abuse of website actions
   - Max 1000 points per day from views/wishlists

2. **One-Time Actions**
   - Signup bonus: Once per user
   - Review: Once per product per user

3. **Order Validation**
   - Points only credited after order completion
   - Refunded orders deduct points

4. **Minimum Conversion**
   - Prevents micro-conversions
   - Minimum 100 points required

---

## 📊 Reports & Analytics

### Admin Dashboard Metrics:

1. **Total Points Issued**
   - Sum of all credited points

2. **Total Points Redeemed**
   - Sum of all debited points

3. **Active Point Balance**
   - Total points in user accounts

4. **Conversion Rate**
   - % of users who convert points

5. **Top Earners**
   - Users with most points

6. **Popular Actions**
   - Which actions earn most points

---

## 🎯 Best Practices

### For Admins:

1. **Set Reasonable Exchange Rates**
   - Don't make points too valuable (inflation)
   - Don't make them worthless (no motivation)
   - Recommended: 100-200 points = 1 currency unit

2. **Balance Action Points**
   - High-value actions: More points
   - Low-effort actions: Fewer points
   - Order purchase: Highest points

3. **Monitor Daily Limits**
   - Adjust based on user behavior
   - Prevent system abuse

4. **Regular Audits**
   - Check for unusual point accumulation
   - Verify transaction integrity

### For Developers:

1. **Always Use Transactions**
   - Wrap point operations in DB transactions
   - Ensure atomicity

2. **Log Everything**
   - Keep detailed transaction logs
   - Include payload data

3. **Handle Edge Cases**
   - Negative balances
   - Concurrent transactions
   - Failed conversions

4. **Test Thoroughly**
   - Test all earning scenarios
   - Test conversion limits
   - Test daily limits

---

## 🐛 Troubleshooting

### Issue: Points Not Credited

**Check:**
1. Is loyalty_point_status = 1?
2. Is the action configured in coin_setups?
3. Has daily limit been reached?
4. Check transaction logs

### Issue: Conversion Failed

**Check:**
1. Does user have minimum points?
2. Is exchange rate configured?
3. Check wallet_status setting
4. Verify user balance

### Issue: Duplicate Points

**Check:**
1. Transaction uniqueness validation
2. Check for duplicate order IDs
3. Review transaction logs

---

## 📚 Related Documentation

- **MULTI_CURRENCY_API_DOCUMENTATION.md** - Currency conversion APIs
- **API_QUICK_REFERENCE.md** - Quick API reference
- **CURRENCY_CONVERSION_GUIDE.md** - Currency system guide

---

**Last Updated:** February 5, 2026
**System Version:** v1.0
**Base Currency:** AED (UAE Dirham)
