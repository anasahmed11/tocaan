<?php

namespace App\Services\Payment\Gateway;

use App\Models\Order;
use App\Services\Payment\PaymentGatewayInterface;
use Str;

class PaypalGateway implements PaymentGatewayInterface
{
    protected $apiKey;

    protected $secretKey;

    public function __construct()
    {
        $this->apiKey = config('payments.gateways.paypal.key');
        $this->secretKey = config('payments.gateways.paypal.secret');
    }

    public function pay(Order $order): array
    {
        // Simulated logic — replace with real SDK calls
        if (! $this->apiKey) {
            return ['success' => false, 'id' => null, 'meta' => ['error' => 'invalid key']];
        }

        // simulate success
        return ['success' => true, 'id' => 'credit_card_'.Str::random(12), 'meta' => ['raw' => 'ok']];
    }
}
