<?php

namespace App\Http\Requests\Reports;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $this->user() !== null
            && $target instanceof User
            && ! $this->user()->is($target);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(Report::reasonsFor(Report::TARGET_USER))],
            'description' => ['nullable', 'string', 'max:1000'],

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
            'item_id.prohibited' => __('reports.validation.target_prohibited'),
            'conversation_id.prohibited' => __('reports.validation.target_prohibited'),
            'reporter_id.prohibited' => __('reports.validation.reporter_prohibited'),
            'status.prohibited' => __('reports.validation.status_prohibited'),
        ];
    }
}
