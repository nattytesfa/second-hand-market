<?php

namespace App\Http\Requests\Reports;

use App\Models\Item;
use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        abort_unless($item instanceof Item && $item->isPubliclyVisible(), 404);

        return $this->user() !== null && ! $item->isOwnedBy($this->user());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(Report::reasonsFor(Report::TARGET_ITEM))],
            'description' => ['nullable', 'string', 'max:1000'],

            // A report can never redirect itself to another target type.
            'item_id' => ['prohibited'],
            'reported_user_id' => ['prohibited'],
            'conversation_id' => ['prohibited'],
            'reporter_id' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => __('reports.validation.reason_required'),
            'reason.in' => __('reports.validation.reason_invalid'),
            'description.max' => __('reports.validation.description_max'),
            'reported_user_id.prohibited' => __('reports.validation.target_prohibited'),
            'conversation_id.prohibited' => __('reports.validation.target_prohibited'),
            'reporter_id.prohibited' => __('reports.validation.reporter_prohibited'),
            'status.prohibited' => __('reports.validation.status_prohibited'),
        ];
    }
}
