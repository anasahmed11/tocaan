<?php

namespace App\Services\Payment;

use App\Services\Payment\Gateway\CreditCardGateway;
use App\Services\Payment\Gateway\PaypalGateway;

class GatewayManager
{
    protected $map = [
        'credit_card' => CreditCardGateway::class,
        'paypal' => PaypalGateway::class,
    ];

    public function resolve(string $name): PaymentGatewayInterface
    {
        if (! isset($this->map[$name])) {
            throw new \Exception(__('Gateway [:name] not supported', ['name' => $name]));
        }

        return app($this->map[$name]);
    }

    public function supportedGateways(): array
    {
        return array_keys($this->map);
    }
}
