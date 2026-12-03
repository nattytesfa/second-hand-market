<?php

namespace App\Http\Requests\Listings;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;

class RejectItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Item $item */
        $item = $this->route('item');

        return $this->user()?->can('reject', $item) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => __('moderation.validation.reason_required'),
            'reason.min' => __('moderation.validation.reason_min'),
            'reason.max' => __('moderation.validation.reason_max'),
        ];
    }
}
