<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:products,slug,' . $product->id,
            'sku' => 'sometimes|string|max:255|unique:products,sku,' . $product->id,
            'price' => 'sometimes|numeric',
            'tax_rate' => 'sometimes|numeric',
            'thumbnail' => 'nullable|string',
            'gallery' => 'nullable|array',
        ];
    }
}

