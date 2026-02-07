<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Traits\AddonHelper;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Config;
use App\CentralLogics\Helpers;

class AppServiceProvider extends ServiceProvider
{
    use AddonHelper;
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        try
        {
            Config::set('addon_admin_routes',$this->get_addon_admin_routes());
            Config::set('get_payment_publish_status',$this->get_payment_publish_status());
            Paginator::useBootstrap();
            foreach(Helpers::get_view_keys() as $key=>$value)
            {
                view()->share($key, $value);
            }
            
            // Register custom Blade directives for currency conversion
            $this->registerCurrencyBladeDirectives();
        }
        catch(\Exception $e)
        {

        }

    }
    
    /**
     * Register custom Blade directives for currency conversion
     */
    protected function registerCurrencyBladeDirectives()
    {
        // @currency(100, 'AED') - Convert and display amount
        \Blade::directive('currency', function ($expression) {
            return "<?php echo \App\Services\CurrencyConversionService::displayAmount({$expression}); ?>";
        });
        
        // @convertAmount(100, 'AED', 'BDT') - Convert amount between currencies
        \Blade::directive('convertAmount', function ($expression) {
            return "<?php echo \App\Services\CurrencyConversionService::convert({$expression}); ?>";
        });
        
        // @conversionRate('AED', 'BDT') - Show conversion rate
        \Blade::directive('conversionRate', function ($expression) {
            return "<?php echo \App\Services\CurrencyConversionService::getConversionRateDisplay({$expression}); ?>";
        });
    }
}
