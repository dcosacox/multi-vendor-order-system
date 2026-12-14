<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderProcessingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $orders = Order::with(['customer', 'subOrders.vendor', 'subOrders.items.product.category'])
            ->latest()
            ->limit(20)
            ->get();

        return OrderResource::collection($orders);
    }

    public function store(CartRequest $request, OrderProcessingService $orderService): JsonResponse
    {
        $order = $orderService->placeOrder(
            cartItems: $request->toCartItemInputs(),
            customer: $request->customer(),
        );

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        $order->load(['customer', 'subOrders.vendor', 'subOrders.items.product.category']);

        return new OrderResource($order);
    }
}
