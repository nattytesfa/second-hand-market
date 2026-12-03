<?php

namespace App\Http\Requests\Listings;

use App\Http\Requests\Listings\Concerns\ValidatesListingPayload;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateItemRequest extends FormRequest
{
    use ValidatesListingPayload;

    public function authorize(): bool
    {
        /** @var Item $item */
        $item = $this->route('item');

        return $this->user()?->can('update', $item) ?? false;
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
     * New images are optional on update; dedicated image endpoints handle adds.
     *
     * @return array<string, mixed>
     */
    protected function imageRules(string $mimes, int $maxKb, int $maxImages): array
    {
        return [
            'images' => ['sometimes', 'array', 'max:'.$maxImages],
            'images.*' => ['file', 'image', 'mimes:'.$mimes, 'max:'.$maxKb],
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
