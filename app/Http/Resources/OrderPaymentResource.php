<?php

namespace App\Http\Resources;

use App\Enums\PaymentStatus;
use App\Models\OrderPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrderPayment */
class OrderPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'payment_id' => $this->payment_id,
            'payment_method' => $this->payment_method,
            'status' => $this->status,
            'status_label' => $this->status ? PaymentStatus::tryFrom($this->status)?->label() ?? __('Unknown') : null,
            'payed_amount' => $this->payed_amount,
            'payment_details' => $this->payment_details,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
