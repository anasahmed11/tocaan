<?php

namespace App\Services\Payment;

use App\Models\Order;

interface PaymentGatewayInterface
{
    /** Process payment and return ['success'=>bool,'id'=>string|null,'meta'=>array] */
    public function pay(Order $order): array;
}
