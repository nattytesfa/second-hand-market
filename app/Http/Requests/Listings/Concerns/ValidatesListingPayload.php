<?php

namespace App\Http\Requests\Listings\Concerns;

use App\Enums\ItemCondition;
use App\Models\Category;
use App\Services\CategoryAttributeValidator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

trait ValidatesListingPayload
{
    /**
     * @return array<string, mixed>
     */
    protected function baseListingRules(): array
    {
        $titleMin = (int) config('marketplace.listing.title_min', 5);
        $titleMax = (int) config('marketplace.listing.title_max', 120);
        $descriptionMin = (int) config('marketplace.listing.description_min', 20);
        $descriptionMax = (int) config('marketplace.listing.description_max', 5000);
        $priceMin = (float) config('marketplace.listing.price_min', 1);
        $priceMax = (float) config('marketplace.listing.price_max', 999_999_999.99);
        $yearMin = (int) config('marketplace.listing.purchase_year_min', 1970);
        $yearMax = (int) date('Y');
        $maxImages = (int) config('marketplace.images.max_per_item', 8);
        $maxKb = (int) config('marketplace.images.max_kilobytes', 5120);
        $mimes = implode(',', (array) config('marketplace.images.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']));

        return [
            'title' => ['required', 'string', 'min:'.$titleMin, 'max:'.$titleMax],
            'description' => ['required', 'string', 'min:'.$descriptionMin, 'max:'.$descriptionMax],
            'parent_category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query
                    ->whereNull('parent_id')
                    ->where('is_active', true)),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'area_id' => [
                'required',
                'integer',
                Rule::exists('areas', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'price' => ['required', 'numeric', 'min:'.$priceMin, 'max:'.$priceMax],
            'is_negotiable' => ['sometimes', 'boolean'],
            'condition' => ['required', Rule::enum(ItemCondition::class)],
            'reason_for_selling' => ['nullable', 'string', 'max:500'],
            'purchase_year' => ['nullable', 'integer', 'min:'.$yearMin, 'max:'.$yearMax],
            'attributes' => ['nullable', 'array'],
            'primary_image_index' => ['nullable', 'integer', 'min:0', 'max:'.max(0, $maxImages - 1)],

            // Privileged fields must never be accepted from the browser.
            'status' => ['prohibited'],
            'is_featured' => ['prohibited'],
            'featured_until' => ['prohibited'],
            'user_id' => ['prohibited'],
            'rejection_reason' => ['prohibited'],
            'views' => ['prohibited'],
        ] + $this->imageRules($mimes, $maxKb, $maxImages);
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function imageRules(string $mimes, int $maxKb, int $maxImages): array;

    protected function withListingValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $parentId = (int) $this->input('parent_category_id');
            $subId = $this->input('category_id');

            $parent = Category::query()->with('children')->find($parentId);

            if (! $parent || ! $parent->is_active || $parent->parent_id !== null) {
                $validator->errors()->add('parent_category_id', __('listings.validation.category_invalid'));

                return;
            }

            $activeChildren = $parent->children->where('is_active', true);

            if ($activeChildren->isNotEmpty()) {
                if (! $subId) {
                    $validator->errors()->add('category_id', __('listings.validation.subcategory_required'));

                    return;
                }

                $child = $activeChildren->firstWhere('id', (int) $subId);

                if (! $child || (int) $child->parent_id !== $parent->id) {
                    $validator->errors()->add('category_id', __('listings.validation.subcategory_invalid'));

                    return;
                }

                $leaf = $child;
            } else {
                if ($subId && (int) $subId !== $parent->id) {
                    $validator->errors()->add('category_id', __('listings.validation.subcategory_invalid'));

                    return;
                }

                $leaf = $parent;
            }

            try {
                $normalized = app(CategoryAttributeValidator::class)
                    ->validate($leaf, $this->input('attributes', []));
                $this->merge([
                    'resolved_category_id' => $leaf->id,
                    'normalized_attributes' => $normalized,
                    'is_negotiable' => $this->boolean('is_negotiable'),
                ]);
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function listingPayload(): array
    {
        return [
            'category_id' => (int) $this->input('resolved_category_id'),
            'area_id' => (int) $this->validated('area_id'),
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'price' => $this->validated('price'),
            'is_negotiable' => $this->boolean('is_negotiable'),
            'condition' => $this->validated('condition'),
            'reason_for_selling' => $this->validated('reason_for_selling'),
            'purchase_year' => $this->validated('purchase_year'),
            'attributes' => $this->input('normalized_attributes', []),
        ];
    }
}
