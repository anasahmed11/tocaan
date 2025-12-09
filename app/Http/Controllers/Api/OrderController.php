<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Exception;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('orders', 'APIs for manage orders')]
final class OrderController extends Controller
{
    private $OrderService;

    public function __construct(OrderService $OrderService)
    {
        $this->OrderService = $OrderService;
    }

    #[Endpoint('get-orders')]
    #[Authenticated]
    #[ResponseFromApiResource(OrderResource::class, Order::class, collection: true, with: ['items'], paginate: 10)]
    #[QueryParam('status', 'in:Pending,Confirmed,Cancelled', 'Field to search by status', required: false, example: 'Pending')]
    #[QueryParam('per_page', 'integer', 'Field to change per page ', required: false, example: 10)]
    public function index(Request $request)
    {
        $data = $this->OrderService->get($request);

        return OrderResource::collection($data);
    }

    #[Endpoint('create-order')]
    #[Authenticated]
    #[ResponseFromApiResource(OrderResource::class, Order::class, 200)]
    #[Response('{"message": "The items field is required.","errors": {"items": ["The items field is required."]}}', 422)]
    public function create(CreateOrderRequest $request)
    {
        try {
            $order = $this->OrderService->create($request);

            return response()->json(OrderResource::make($order), 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    #[Endpoint('update-order')]
    #[Authenticated]
    #[UrlParam('id', 'integer', 'The ID of the order.')]
    #[ResponseFromApiResource(OrderResource::class, Order::class, 200)]
    #[Response('{"message": "Cannot edit order that has payments"}', 403)]
    #[Response('{"message": "The items field is required.","errors": {"items": ["The items field is required."]}}', 422)]
    #[Response('{"message": "Order not found"}', 404)]
    public function update(UpdateOrderRequest $request, Order $order)
    {
        try {
            $order = $this->OrderService->update($request, $order);

            return response()->json(OrderResource::make($order), 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }

    #[Endpoint('delete-order')]
    #[Authenticated]
    #[UrlParam('id', 'integer', 'The ID of the order.')]
    #[Response('{"message": "order deleted successfully"}', 200)]
    #[Response('{"message": "Cannot delete order that has payments"}', 403)]
    #[Response('{"message": "Order not found"}', 404)]
    public function delete(Order $order)
    {
        try {
            $order = $this->OrderService->delete($order);

            return response()->json([
                'message' => __('order deleted successfully'),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }
    }
}
