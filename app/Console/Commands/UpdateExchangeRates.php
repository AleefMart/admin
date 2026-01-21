<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CurrencyService;
use App\Models\CurrencyExchangeHistory;

class UpdateExchangeRates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'currency:update-rates {--force : Force update even if rates are recent}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update exchange rates for all active currencies';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🔄 Starting exchange rate update...');
        
        $forceUpdate = $this->option('force');
        
        if ($forceUpdate) {
            $this->warn('⚠️  Force update enabled - updating all rates regardless of age');
        }

        try {
            $success = CurrencyService::updateExchangeRates($forceUpdate);
            
            if ($success) {
                $this->info('✅ Exchange rates updated successfully!');
                
                // Show some statistics
                $this->showUpdateStatistics();
                
                // Clean old history records
                $this->info('🧹 Cleaning old exchange rate history...');
                $deletedRecords = CurrencyExchangeHistory::cleanOldRecords(6); // Keep 6 months
                $this->info("🗑️  Deleted {$deletedRecords} old history records");
                
                return Command::SUCCESS;
            } else {
                $this->error('❌ Failed to update exchange rates');
                return Command::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('💥 Error updating exchange rates: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Show update statistics
     */
    private function showUpdateStatistics()
    {
        $currencies = CurrencyService::getActiveCurrencies();
        $exchangeRates = CurrencyService::getExchangeRates();
        
        $this->info('📊 Update Statistics:');
        $this->table(
            ['Currency', 'Rate', 'Last Updated', 'Source'],
            $currencies->map(function ($currency) {
                return [
                    $currency->currency_code,
                    number_format($currency->exchange_rate, 6),
                    $currency->rate_updated_at ? $currency->rate_updated_at->diffForHumans() : 'Never',
                    $currency->rate_source ?? 'Unknown'
                ];
            })->toArray()
        );

        // Show volatility information
        $this->info('📈 Volatility Scores (Last 7 days):');
        $volatilityScores = CurrencyService::getVolatilityScores(7);
        
        foreach ($volatilityScores as $currencyCode => $score) {
            $level = $score < 1 ? 'Low' : ($score < 3 ? 'Medium' : 'High');
            $this->line("  {$currencyCode}: {$score} ({$level})");
        }
    }
}