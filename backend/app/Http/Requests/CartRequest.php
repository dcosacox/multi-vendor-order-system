<?php

namespace App\Http\Requests;

use App\DTOs\CartItemInput;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;

class CartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return CartItemInput[]
     */
    public function toCartItemInputs(): array
    {
        return array_map(
            fn (array $item) => new CartItemInput(
                productId: (int) $item['product_id'],
                quantity: (int) $item['quantity'],
            ),
            $this->validated('items')
        );
    }

    public function customer(): ?Customer
    {
        $customerId = $this->validated('customer_id');

        return $customerId !== null ? Customer::find($customerId) : null;
    }
}
