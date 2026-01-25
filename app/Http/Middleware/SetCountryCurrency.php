<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;
use App\Models\Country;
use App\Models\Currency;

class SetCountryCurrency
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get selected country from session or default to UAE
        $selectedCountryCode = Session::get('selected_country', 'AE');
        
        \Log::debug('SetCountryCurrency middleware - Start', [
            'session_country' => $selectedCountryCode,
            'request_path' => $request->path()
        ]);
        
        $country = Country::where('iso2', $selectedCountryCode)->first();
        
        if (!$country) {
            \Log::warning('SetCountryCurrency - Country not found: ' . $selectedCountryCode);
            $country = Country::where('is_default', true)->first();
            if (!$country) {
                // Fallback to UAE if no default is set
                $country = Country::where('iso2', 'AE')->first();
            }
            
            // Only update session if we found a different country
            if ($country && $country->iso2 !== $selectedCountryCode) {
                Session::put('selected_country', $country->iso2);
                Session::put('selected_currency', $country->currency_code);
                \Log::info('SetCountryCurrency - Updated session to fallback country', [
                    'new_country' => $country->iso2
                ]);
            }
        }
        
        if ($country) {
            // Ensure currency is set (but don't override country)
            Session::put('selected_currency', $country->currency_code);
            
            // Share country and currency data with all views
            view()->share('selectedCountry', $country);
            
            $currency = Currency::where('currency_code', $country->currency_code)->first();
            if ($currency) {
                view()->share('selectedCurrency', $currency);
            }
            
            \Log::debug('SetCountryCurrency middleware - Final', [
                'country' => $country->name,
                'iso2' => $country->iso2,
                'currency' => $country->currency_code
            ]);
        }
        
        return $next($request);
    }
}
