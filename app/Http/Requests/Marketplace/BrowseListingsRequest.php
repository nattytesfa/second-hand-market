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
            $this->merge(['q' => null]);

            return;
        }

        $search = strip_tags($search);
        $search = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $search);
        $search = trim((string) preg_replace('/\s+/u', ' ', $search));

        if ($search === '') {
            $this->merge(['q' => null]);

            return;
        }

        $length = mb_strlen($search);

        // Ignore too-short input instead of bouncing the user back to the
        // referring page (e.g. home) with a validation error.
        if ($length < 2) {
            $this->merge(['q' => null]);

            return;
        }

        if ($length > 100) {
            $search = mb_substr($search, 0, 100);
        }

        $this->merge(['q' => $search]);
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
