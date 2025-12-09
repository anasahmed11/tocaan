<?php

declare(strict_types=1);

namespace App\Http\Requests\OrderPayment;

use App\Services\Payment\GatewayManager;
use Illuminate\Foundation\Http\FormRequest;

final class ProcessPaymentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $gatewayManager = app(GatewayManager::class);

        return [
            'payment_method' => [
                'required',
                'string',
                'in:'.implode(',', $gatewayManager->supportedGateways()),
            ],
        ];
    }
}
