<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\PaymentFailedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderPayment\ProcessPaymentRequest;
use App\Http\Resources\OrderPaymentResource;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Services\Payment\OrderPaymentService;
use Exception;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('order-payments', 'APIs for manage order payments')]
final class OrderPaymentController extends Controller
{
    private $OrderPaymentService;

    public function __construct(OrderPaymentService $OrderPaymentService)
    {
        $this->OrderPaymentService = $OrderPaymentService;
    }

    #[Endpoint('get-payments')]
    #[Authenticated]
    #[ResponseFromApiResource(OrderPaymentResource::class, OrderPayment::class, collection: true, paginate: 10)]
    #[QueryParam('order_id', 'integer', 'Field to filter by specific order id', required: false)]
    #[QueryParam('per_page', 'integer', 'Field to change per page ', required: false, example: 10)]
    public function index(Request $request)
    {
        $data = $this->OrderPaymentService->get($request);

        return OrderPaymentResource::collection($data);
    }

    #[Endpoint('process-payment')]
    #[Authenticated]
    #[UrlParam('id', 'integer', 'The ID of the order.')]
    #[ResponseFromApiResource(OrderPaymentResource::class, OrderPayment::class, 200)]
    #[Response('{"message": "The payment_method field is required.","errors": {"payment_method": ["The payment_method field is required."]}}', 422)]
    #[Response('{"message": "Payments allowed only for confirmed orders."}', 422)]
    #[Response('{"message": "Order not found"}', 404)]
    public function process(ProcessPaymentRequest $request, Order $order)
    {
        try {
            $orderPayment = $this->OrderPaymentService->process($order, $request);

            return response()->json(OrderPaymentResource::make($orderPayment), 200);

        } catch (PaymentFailedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatus());

        } catch (Exception $e) {
            return response()->json([
                'message' => __('An unexpected error occurred'),
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
