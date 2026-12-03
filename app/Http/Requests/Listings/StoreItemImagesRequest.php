<?php

namespace App\Http\Requests\Listings;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;

class StoreItemImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Item $item */
        $item = $this->route('item');

        return $this->user()?->can('manageImages', $item) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxImages = (int) config('marketplace.images.max_per_item', 8);
        $maxKb = (int) config('marketplace.images.max_kilobytes', 5120);
        $mimes = implode(',', (array) config('marketplace.images.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']));

        return [
            'images' => ['required', 'array', 'min:1', 'max:'.$maxImages],
            'images.*' => ['required', 'file', 'image', 'mimes:'.$mimes, 'max:'.$maxKb],
            'primary_image_index' => ['nullable', 'integer', 'min:0', 'max:'.($maxImages - 1)],
        ];
    }
}
