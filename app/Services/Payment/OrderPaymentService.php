<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailedException;
use App\Models\Order;
use App\Models\OrderPayment;
use DB;

final class OrderPaymentService
{
    protected $gatewayManager;

    public function __construct(GatewayManager $manager)
    {
        $this->gatewayManager = $manager;
    }

    public function search($request)
    {
        $filter = OrderPayment::when($request->get('order_id'), function ($filter) use ($request) {
            $filter->where(function ($filter) use ($request) {
                return $filter->where('order_id', $request->query->get('order_id'));
            });
        });

        return $filter;

    }

    public function get($request)
    {
        $per_page = $request->per_page ?? 10;

        return $this->search($request)
            ->orderByDesc('created_at')
            ->paginate($per_page);
    }

    public function process(Order $order, $request)
    {
        if ($order->status !== OrderStatus::Confirmed->value) {
            throw new PaymentFailedException(__('Payments allowed only for confirmed orders.'), 422);
        }

        if ($order->payment_status === OrderPaymentStatus::Paid->value) {
            throw new PaymentFailedException(__('This order has already been paid.'), 422);
        }

        return DB::transaction(function () use ($order, $request) {
            $payment = $order->payments()->create([
                'status' => PaymentStatus::Pending->value,
                'payment_method' => $request->payment_method,
            ]);

            $gateway = $this->gatewayManager->resolve($request->payment_method);
            $result = $gateway->pay($order);

            $payment->payment_id = $result['id'] ?? null;
            $payment->status = $result['success'] ? PaymentStatus::Successful->value : PaymentStatus::Failed->value;
            $payment->payment_details = $result['meta'] ?? [];
            $payment->payed_amount = $result['success'] ? $order->total : 0;
            $payment->save();

            if (! $result['success']) {
                $errorMessage = $result['meta']['error'] ?? 'Unknown error';
                throw new PaymentFailedException(__('Payment could not be processed: ').__($errorMessage), 422);
            }

            // mark order as paid
            $order->update([
                'payment_status' => OrderPaymentStatus::Paid->value,
            ]);

            return $payment;
        });
    }
}
