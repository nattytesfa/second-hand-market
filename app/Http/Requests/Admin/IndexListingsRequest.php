<?php

namespace App\Http\Requests\Admin;

use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexListingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('moderateAny', Item::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $search = $this->query('q');

        if (! is_string($search)) {
            return;
        }

        $search = strip_tags($search);
        $search = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $search);
        $search = trim((string) preg_replace('/\s+/u', ' ', $search));

        $this->merge(['q' => $search === '' ? null : mb_substr($search, 0, 100)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(ItemStatus::values())],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
