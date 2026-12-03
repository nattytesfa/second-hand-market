<?php

namespace App\Http\Requests\Listings;

use App\Http\Requests\Listings\Concerns\ValidatesListingPayload;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreItemRequest extends FormRequest
{
    use ValidatesListingPayload;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Item::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->baseListingRules();
    }

    public function withValidator(Validator $validator): void
    {
        $this->withListingValidator($validator);
    }

    /**
     * @return array<string, mixed>
     */
    protected function imageRules(string $mimes, int $maxKb, int $maxImages): array
    {
        $min = (int) config('marketplace.images.min_per_item', 1);

        return [
            'images' => ['required', 'array', 'min:'.$min, 'max:'.$maxImages],
            'images.*' => ['required', 'file', 'image', 'mimes:'.$mimes, 'max:'.$maxKb],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.prohibited' => __('listings.validation.status_prohibited'),
            'is_featured.prohibited' => __('listings.validation.featured_prohibited'),
            'user_id.prohibited' => __('listings.validation.ownership_prohibited'),
        ];
    }
}
