<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address_id' => [
                'nullable',
                'integer',
                'prohibits:address_name,address_type,district_id,address',
                Rule::exists('addresses', 'id')->where(
                    fn ($query) => $query->where('user_id', $this->user()->id)
                ),
            ],
            'address_name' => ['required_without:address_id', 'string', 'max:255'],
            'address_type' => ['required_without:address_id', 'in:billing,shipping'],
            'district_id' => ['required_without:address_id', 'integer', 'exists:districts,id'],
            'address' => ['required_without:address_id', 'string'],
        ];
    }
}
