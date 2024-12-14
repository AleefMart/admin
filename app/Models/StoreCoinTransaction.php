<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreCoinTransaction extends Model
{
    use HasFactory;

    protected $fillable = ['store_id','vendor_id','debit','credit','amount','current_coin','action','payload'];

    protected $casts = [
        'payload' => 'array'
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}