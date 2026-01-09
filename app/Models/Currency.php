<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'country',
        'currency_code', 
        'currency_symbol', 
        'exchange_rate',
        'is_active',
        'is_default',
        'rate_updated_at',
        'rate_source',
        'decimal_places'
    ];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'rate_updated_at' => 'datetime',
        'decimal_places' => 'integer'
    ];

    /**
     * Scope to get only active currencies
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get default currency
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Get the default currency
     */
    public static function getDefault()
    {
        return static::default()->first();
    }

    /**
     * Get active currencies
     */
    public static function getActive()
    {
        return static::active()->orderBy('currency_code')->get();
    }

    /**
     * Convert amount from one currency to another
     */
    public static function convert($amount, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        $fromRate = static::where('currency_code', $fromCurrency)->first()?->exchange_rate ?? 1;
        $toRate = static::where('currency_code', $toCurrency)->first()?->exchange_rate ?? 1;

        // Convert to base currency first, then to target currency
        $baseAmount = $amount / $fromRate;
        return $baseAmount * $toRate;
    }

    /**
     * Format amount with currency symbol
     */
    public function formatAmount($amount, $symbolPosition = 'left')
    {
        $formattedAmount = number_format($amount, $this->decimal_places);
        
        return $symbolPosition === 'right' 
            ? $formattedAmount . ' ' . $this->currency_symbol
            : $this->currency_symbol . ' ' . $formattedAmount;
    }

    /**
     * Check if exchange rate is outdated (older than 6 hours)
     */
    public function isRateOutdated()
    {
        if (!$this->rate_updated_at) {
            return true;
        }

        return $this->rate_updated_at->diffInHours(now()) > 6;
    }
}
