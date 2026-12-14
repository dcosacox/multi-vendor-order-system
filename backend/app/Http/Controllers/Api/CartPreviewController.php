<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartRequest;
use App\Http\Resources\PricingSummaryResource;
use App\Services\OrderProcessingService;

class CartPreviewController extends Controller
{
    public function store(CartRequest $request, OrderProcessingService $orderService): PricingSummaryResource
    {
        $summary = $orderService->preview(
            cartItems: $request->toCartItemInputs(),
            customer: $request->customer(),
        );

        return new PricingSummaryResource($summary);
    }
}
