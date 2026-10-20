<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string',
            'cart_id' => ['nullable', 'integer', 'exists:carts,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $cartId = $this->input('cart_id', $this->input('cartId'));

        if ($cartId !== null && $cartId !== '') {
            $this->merge([
                'cart_id' => (int) $cartId,
            ]);
        }
    }
}
