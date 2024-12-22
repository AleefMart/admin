<?php

namespace App\Models;

use App\Traits\ReportFilter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreCoinTransaction extends Model
{
    use HasFactory, ReportFilter;

    protected $fillable = ['store_id','vendor_id','debit','credit','amount','current_coin','action','payload'];

    protected $casts = [
        'payload' => 'array'
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}