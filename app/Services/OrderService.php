<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use DB;
use Exception;

final class OrderService
{
    public function __construct() {}

    public function search($request)
    {
        $filter = Order::when($request->get('status'), function ($filter) use ($request) {
            $filter->where(function ($filter) use ($request) {
                return $filter->where('status', $request->query->get('status'));
            });
        });

        return $filter;

    }

    public function get($request)
    {
        $per_page = $request->per_page ?? 10;

        return $this->search($request)
            ->with('items')
            ->orderByDesc('created_at')
            ->paginate($per_page);
    }

    public function create($request)
    {
        DB::beginTransaction();
        $order = Order::create(
            [
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone ?? null,
                'status' => OrderStatus::Pending->value,
            ]
        );
        foreach ($request->items as $item) {

            $subtotal = $item['quantity'] * $item['price'];

            $order->items()->create([
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'sub_total' => $subtotal,
            ]);
        }
        $order->load('items');
        $this->recalcOrderTotal($order);
        DB::commit();

        return $order;
    }

    public function update($request, Order $order)
    {
        DB::beginTransaction();

        try {
            if ($order->payments()->exists()) {
                throw new Exception(__('Cannot edit order that has payments'));
            }
            // Update order basic info
            $order->update([
                'customer_name' => $request->customer_name ?? $order->customer_name,
                'customer_email' => $request->customer_email ?? $order->customer_email,
                'customer_phone' => $request->customer_phone ?? $order->customer_phone,
                'status' => $request->status ?? $order->status,
            ]);

            // Delete old items
            $order->items()->delete();

            // Re-create items
            foreach ($request->items as $item) {
                $subtotal = $item['quantity'] * $item['price'];

                $order->items()->create([
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'sub_total' => $subtotal,
                ]);
            }

            // Reload items + recalc total
            $order->load('items');
            $this->recalcOrderTotal($order);

            DB::commit();

            return $order;

        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(Order $order)
    {
        if ($order->payments()->count() !== 0) {
            throw new Exception(__('Cannot delete order that has payments'));
        }
        $order->delete();

        return true;
    }

    private function recalcOrderTotal(Order $order)
    {
        $total = $order->items()->sum('sub_total');

        $order->update([
            'total' => $total,
        ]);
    }
}
