<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user');

        // Authorize against a manageable role so an invalid submitted role is
        // reported as a validation error instead of a misleading 403.
        return $target instanceof User
            && ($this->user()?->can('updateRole', [$target, User::ROLE_ADMIN]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(User::MANAGEABLE_ROLES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => __('admin.validation.role_required'),
            'role.in' => __('admin.validation.role_invalid'),
        ];
    }
}
