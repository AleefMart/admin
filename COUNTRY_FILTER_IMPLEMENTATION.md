# Country Filter Implementation Guide

## Overview
This guide explains how to implement global country filtering across the entire admin application. When a country is selected from the top dropdown, all data (stores, orders, items, customers, etc.) will be filtered to show only data from that country.

## How It Works

### 1. Country Selection
- User selects a country from the dropdown in the header
- Selection is stored in session: `selected_country`
- Options: 'all' (show all countries) or specific country code (e.g., 'BD', 'AE', 'US')

### 2. Middleware
The `SetCountryCurrency` middleware:
- Reads the selected country from session
- Sets the appropriate currency
- Shares country data with all views

### 3. Filtering Service
Use `CountryFilterService` to apply filters in controllers:

```php
use App\Services\CountryFilterService;

// In your controller method:
$stores = Store::query();
$stores = CountryFilterService::filterStores($stores);
$stores = $stores->paginate(10);
```

## Implementation by Module

### Stores/Vendors
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $stores = Store::with('vendor', 'module');
    
    // Apply country filter
    $stores = CountryFilterService::filterStores($stores);
    
    // ... rest of your query logic
    $stores = $stores->paginate(config('default_pagination'));
    
    return view('admin-views.vendor.list', compact('stores'));
}
```

### Orders
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $orders = Order::with('store', 'customer');
    
    // Apply country filter
    $orders = CountryFilterService::filterOrders($orders);
    
    // ... rest of your query logic
    $orders = $orders->paginate(config('default_pagination'));
    
    return view('admin-views.order.list', compact('orders'));
}
```

### Items/Products
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $items = Item::with('store', 'category');
    
    // Apply country filter
    $items = CountryFilterService::filterItems($items);
    
    // ... rest of your query logic
    $items = $items->paginate(config('default_pagination'));
    
    return view('admin-views.item.list', compact('items'));
}
```

### Customers
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $customers = User::with('addresses');
    
    // Apply country filter
    $customers = CountryFilterService::filterCustomers($customers);
    
    // ... rest of your query logic
    $customers = $customers->paginate(config('default_pagination'));
    
    return view('admin-views.customer.list', compact('customers'));
}
```

### Delivery Men
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $deliveryMen = DeliveryMan::with('zone');
    
    // Apply country filter
    $deliveryMen = CountryFilterService::filterDeliveryMen($deliveryMen);
    
    // ... rest of your query logic
    $deliveryMen = $deliveryMen->paginate(config('default_pagination'));
    
    return view('admin-views.delivery-man.list', compact('deliveryMen'));
}
```

### Transactions
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $transactions = OrderTransaction::with('store', 'order');
    
    // Apply country filter
    $transactions = CountryFilterService::filterTransactions($transactions);
    
    // ... rest of your query logic
    $transactions = $transactions->paginate(config('default_pagination'));
    
    return view('admin-views.transaction.list', compact('transactions'));
}
```

### Reviews
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $reviews = Review::with('store', 'customer', 'item');
    
    // Apply country filter
    $reviews = CountryFilterService::filterReviews($reviews);
    
    // ... rest of your query logic
    $reviews = $reviews->paginate(config('default_pagination'));
    
    return view('admin-views.review.list', compact('reviews'));
}
```

### Campaigns
```php
use App\Services\CountryFilterService;

public function list(Request $request)
{
    $campaigns = Campaign::with('stores');
    
    // Apply country filter
    $campaigns = CountryFilterService::filterCampaigns($campaigns);
    
    // ... rest of your query logic
    $campaigns = $campaigns->paginate(config('default_pagination'));
    
    return view('admin-views.campaign.list', compact('campaigns'));
}
```

## Dashboard Statistics

For dashboard statistics, apply country filter to all queries:

```php
use App\Services\CountryFilterService;

public function dashboard()
{
    // Total stores
    $totalStores = Store::query();
    $totalStores = CountryFilterService::filterStores($totalStores);
    $totalStores = $totalStores->count();
    
    // Total orders
    $totalOrders = Order::query();
    $totalOrders = CountryFilterService::filterOrders($totalOrders);
    $totalOrders = $totalOrders->count();
    
    // Total revenue
    $totalRevenue = Order::query();
    $totalRevenue = CountryFilterService::filterOrders($totalRevenue);
    $totalRevenue = $totalRevenue->sum('order_amount');
    
    // Format currency based on selected country
    $formattedRevenue = \App\CentralLogics\Helpers::format_currency_by_country($totalRevenue);
    
    return view('admin-views.dashboard', compact(
        'totalStores',
        'totalOrders',
        'formattedRevenue'
    ));
}
```

## Checking Active Filter in Views

In Blade templates, you can check if a country filter is active:

```blade
@php
    $selectedCountry = session('selected_country', 'all');
    $isFiltered = $selectedCountry !== 'all';
@endphp

@if($isFiltered)
    <div class="alert alert-info">
        <i class="tio-filter-list"></i>
        Showing data for: {{ \App\Services\CountryFilterService::getSelectedCountryName() }}
        <a href="{{ route('admin.country.change', ['country_code' => 'all']) }}" class="btn btn-sm btn-secondary">
            Show All Countries
        </a>
    </div>
@endif
```

## Controllers to Update

Update these controllers to apply country filtering:

1. **VendorController** - Store listings
2. **OrderController** - Order listings
3. **ItemController** - Item/Product listings
4. **CustomerController** - Customer listings
5. **DeliveryManController** - Delivery man listings
6. **DashboardController** - Dashboard statistics
7. **TransactionController** - Transaction listings
8. **ReviewController** - Review listings
9. **CampaignController** - Campaign listings
10. **ReportController** - All reports

## Testing

1. Select "All Countries" - should show all data
2. Select "Bangladesh" - should show only BD stores, orders, items, etc.
3. Select "UAE" - should show only AE stores, orders, items, etc.
4. Currency should automatically change based on selected country
5. All amounts should display in the selected country's currency

## Notes

- The filter persists across page navigation (stored in session)
- Page reload is triggered after country selection to apply filters
- Currency formatting automatically adjusts based on selected country
- Use `CountryFilterService::isFilterActive()` to check if filtering is active
- Use `CountryFilterService::getSelectedCountryName()` to get the country name for display
