<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProCoinTransactionsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'credit' => $this->credit,
            'balance' => $this->balance,
            'transaction_type' => $this->transaction_type,
            'order_id' => $this->payload['order_id'] ?? null,
            'created_at' => $this->created_at,
            'status' => $this->status == 1 ? 'credited' : 'pending'
        ];
    }
}
