<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExchangeOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\ExchangeOffer::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'offered_item_id' => ['required', 'integer', 'exists:items,id'],
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
