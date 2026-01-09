<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\UserCurrencyPreference;
use App\Services\CurrencyService;
use App\CentralLogics\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CurrencyController extends Controller
{
    /**
     * Get all active currencies
     */
    public function index()
    {
        try {
            $currencies = CurrencyService::getActiveCurrencies();
            $defaultCurrency = CurrencyService::getDefaultCurrency();

            return response()->json([
                'currencies' => $currencies,
                'default_currency' => $defaultCurrency,
                'total_count' => $currencies->count()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'currency', 'message' => 'Failed to fetch currencies']]
            ], 500);
        }
    }

    /**
     * Get exchange rates for all active currencies
     */
    public function exchangeRates()
    {
        try {
            $rates = CurrencyService::getExchangeRates();
            $defaultCurrency = CurrencyService::getDefaultCurrency();

            return response()->json([
                'exchange_rates' => $rates,
                'base_currency' => $defaultCurrency->currency_code ?? 'USD',
                'last_updated' => now()->toISOString()
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'exchange_rates', 'message' => 'Failed to fetch exchange rates']]
            ], 500);
        }
    }

    /**
     * Convert amount between currencies
     */
    public function convert(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0',
            'from_currency' => 'required|string|size:3',
            'to_currency' => 'required|string|size:3'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        try {
            $convertedAmount = CurrencyService::convert(
                $request->amount,
                $request->from_currency,
                $request->to_currency
            );

            $formattedAmount = CurrencyService::formatAmount($convertedAmount, $request->to_currency);

            return response()->json([
                'original_amount' => $request->amount,
                'from_currency' => $request->from_currency,
                'to_currency' => $request->to_currency,
                'converted_amount' => $convertedAmount,
                'formatted_amount' => $formattedAmount,
                'exchange_rate' => $convertedAmount / $request->amount
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'conversion', 'message' => 'Failed to convert currency']]
            ], 500);
        }
    }

    /**
     * Get user's currency preference
     */
    public function getUserCurrency(Request $request)
    {
        try {
            $userId = $request->user()?->id;
            $guestId = $request->guest_id;

            $currency = CurrencyService::getUserCurrency($userId, $guestId);

            return response()->json([
                'currency' => $currency,
                'is_default' => $currency->is_default ?? false
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'user_currency', 'message' => 'Failed to fetch user currency']]
            ], 500);
        }
    }

    /**
     * Set user's currency preference
     */
    public function setUserCurrency(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'currency_code' => 'required|string|size:3|exists:currencies,currency_code',
            'guest_id' => $request->user() ? 'nullable' : 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        try {
            $userId = $request->user()?->id;
            $guestId = $request->guest_id;

            // Validate currency is active
            $currency = Currency::where('currency_code', $request->currency_code)
                              ->active()
                              ->first();

            if (!$currency) {
                return response()->json([
                    'errors' => [['code' => 'currency_code', 'message' => 'Currency is not active or does not exist']]
                ], 403);
            }

            $success = CurrencyService::setUserCurrency($request->currency_code, $userId, $guestId);

            if ($success) {
                return response()->json([
                    'message' => 'Currency preference updated successfully',
                    'currency' => $currency
                ], 200);
            } else {
                return response()->json([
                    'errors' => [['code' => 'update', 'message' => 'Failed to update currency preference']]
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'user_currency', 'message' => 'Failed to set user currency']]
            ], 500);
        }
    }

    /**
     * Get price in multiple currencies
     */
    public function getMultiCurrencyPrice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0',
            'base_currency' => 'required|string|size:3',
            'target_currencies' => 'nullable|array',
            'target_currencies.*' => 'string|size:3'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        try {
            $prices = CurrencyService::getPriceInMultipleCurrencies(
                $request->amount,
                $request->base_currency,
                $request->target_currencies
            );

            return response()->json([
                'base_amount' => $request->amount,
                'base_currency' => $request->base_currency,
                'converted_prices' => $prices
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'multi_currency', 'message' => 'Failed to get multi-currency prices']]
            ], 500);
        }
    }

    /**
     * Get supported payment methods for currency
     */
    public function getSupportedPaymentMethods(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'currency_code' => 'required|string|size:3'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        try {
            $supportedMethods = CurrencyService::getSupportedPaymentMethods($request->currency_code);

            return response()->json([
                'currency_code' => $request->currency_code,
                'supported_payment_methods' => $supportedMethods,
                'total_methods' => count($supportedMethods)
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'payment_methods', 'message' => 'Failed to get supported payment methods']]
            ], 500);
        }
    }

    /**
     * Get currency suggestion based on location
     */
    public function getCurrencySuggestion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'ip_address' => 'nullable|ip',
            'timezone' => 'nullable|string',
            'guest_id' => $request->user() ? 'nullable' : 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        try {
            $userId = $request->user()?->id;
            $guestId = $request->guest_id;
            $ipAddress = $request->ip_address ?: $request->ip();
            
            $coordinates = null;
            if ($request->latitude && $request->longitude) {
                $coordinates = [
                    'latitude' => $request->latitude,
                    'longitude' => $request->longitude
                ];
            }

            $suggestion = \App\Services\LocationCurrencyService::getSuggestedCurrency(
                $userId, 
                $guestId, 
                $ipAddress, 
                $coordinates
            );

            return response()->json([
                'current_currency' => $suggestion['current_currency'],
                'suggested_currency' => $suggestion['suggested_currency'],
                'should_suggest' => $suggestion['should_suggest'],
                'reason' => $suggestion['reason'],
                'location_info' => $suggestion['location_info'] ?? null,
                'message' => $this->getSuggestionMessage($suggestion)
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'currency_suggestion', 'message' => 'Failed to get currency suggestion']]
            ], 500);
        }
    }

    /**
     * Update exchange rates (admin only)
     */
    public function updateExchangeRates(Request $request)
    {
        // This should be protected by admin middleware
        try {
            $forceUpdate = $request->boolean('force_update', false);
            $success = CurrencyService::updateExchangeRates($forceUpdate);

            if ($success) {
                return response()->json([
                    'message' => 'Exchange rates updated successfully',
                    'updated_at' => now()->toISOString()
                ], 200);
            } else {
                return response()->json([
                    'errors' => [['code' => 'update', 'message' => 'Failed to update exchange rates']]
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'errors' => [['code' => 'exchange_rates', 'message' => 'Failed to update exchange rates']]
            ], 500);
        }
    }

    /**
     * Get user-friendly suggestion message
     */
    private function getSuggestionMessage($suggestion)
    {
        if (!$suggestion['should_suggest']) {
            return null;
        }

        $country = $suggestion['location_info']['country'] ?? 'your location';
        $currency = $suggestion['suggested_currency'];
        
        return "We noticed you're in {$country}. Would you like to switch to {$currency->currency_code} ({$currency->currency_symbol})?";
    }
}