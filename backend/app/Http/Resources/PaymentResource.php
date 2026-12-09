<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'invoice_id' => $this->invoice_id, 'amount' => $this->amount, 'proof_path' => $this->proof_path, 'status' => $this->status, 'rejection_reason' => $this->rejection_reason, 'reviewed_at' => $this->reviewed_at?->toISOString()];
    }
}
