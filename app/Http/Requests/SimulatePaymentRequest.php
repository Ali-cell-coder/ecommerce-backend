<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimulatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'successful' => ['required', 'boolean'],
            'failure_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
