<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMarketplaceSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageSettings', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'featured_listing_price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:'.config('marketplace.listing.price_max', 999_999_999.99),
            ],
            'featured_listing_duration_days' => [
                'required',
                'integer',
                'min:1',
                'max:'.config('marketplace.featured.max_duration_days', 365),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'featured_listing_price.required' => __('admin.validation.featured_price_required'),
            'featured_listing_price.numeric' => __('admin.validation.featured_price_numeric'),
            'featured_listing_price.decimal' => __('admin.validation.featured_price_decimal'),
            'featured_listing_price.min' => __('admin.validation.featured_price_min'),
            'featured_listing_price.max' => __('admin.validation.featured_price_max'),
            'featured_listing_duration_days.required' => __('admin.validation.featured_duration_required'),
            'featured_listing_duration_days.integer' => __('admin.validation.featured_duration_integer'),
            'featured_listing_duration_days.min' => __('admin.validation.featured_duration_min'),
            'featured_listing_duration_days.max' => __('admin.validation.featured_duration_max'),
        ];
    }
}
