<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CurrencyService;

class UpdateExchangeRates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'currency:update-rates {--force : Force update all rates}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update exchange rates from external API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating exchange rates...');
        
        $forceUpdate = $this->option('force');
        $success = CurrencyService::updateExchangeRates($forceUpdate);
        
        if ($success) {
            $this->info('Exchange rates updated successfully!');
            return Command::SUCCESS;
        } else {
            $this->error('Failed to update exchange rates. Check logs for details.');
            return Command::FAILURE;
        }
    }
}