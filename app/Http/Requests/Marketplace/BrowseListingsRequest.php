<?php

namespace App\Http\Requests\Marketplace;

use Illuminate\Foundation\Http\FormRequest;

class BrowseListingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $search = $this->query('q');

        if ($search === null || $search === '') {
            $search = $this->query('search');
        }

        if (! is_string($search)) {
            return;
        }

        $search = strip_tags($search);
        $search = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $search);
        $search = trim((string) preg_replace('/\s+/u', ' ', $search));

        $this->merge(['q' => $search === '' ? null : $search]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.min' => __('marketplace.errors.search_min'),
            'q.max' => __('marketplace.errors.search_max'),
        ];
    }
}
