<?php

namespace App\Services\Payment\Gateway;

use App\Models\Order;
use App\Services\Payment\PaymentGatewayInterface;
use Str;

class CreditCardGateway implements PaymentGatewayInterface
{
    protected $apiKey;

    protected $secretKey;

    public function __construct()
    {
        $this->apiKey = config('payments.gateways.credit_card.key');
        $this->secretKey = config('payments.gateways.credit_card.secret');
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
