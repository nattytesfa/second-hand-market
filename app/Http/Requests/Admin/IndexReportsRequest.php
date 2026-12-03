<?php

namespace App\Http\Requests\Admin;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexReportsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Report::class) ?? false;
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
        $reasons = array_values(array_unique(array_merge(
            ...array_values(Report::REASONS)
        )));

        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in([
                Report::STATUS_PENDING,
                Report::STATUS_REVIEWED,
                Report::STATUS_RESOLVED,
                Report::STATUS_DISMISSED,
            ])],
            'target' => ['nullable', 'string', Rule::in([
                Report::TARGET_ITEM,
                Report::TARGET_USER,
                Report::TARGET_CONVERSATION,
            ])],
            'reason' => ['nullable', 'string', Rule::in($reasons)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
