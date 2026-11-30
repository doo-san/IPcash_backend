<?php

namespace App\Http\Requests\Cashio;

use Illuminate\Foundation\Http\FormRequest;

class CashioQuoteRequest extends FormRequest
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
            'direction' => ['required', 'in:cashIn,cashOut'],
            'providerId' => ['nullable', 'string'],
            'amountXof' => ['required', 'integer', 'min:1'],
            'promoCode' => ['nullable', 'string'],
        ];
    }
}
