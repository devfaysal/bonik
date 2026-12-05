<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffAccountRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['permissions' => []]);
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($staff)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'permissions' => ['present', 'array', 'list', 'max:'.count(AccessControl::STAFF_GRANTS)],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_keys(AccessControl::STAFF_GRANTS))],
            'is_active' => ['required', 'boolean'],
            'password' => User::newPasswordRules(required: $staff === null),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['password.regex' => __('Use a password no longer than 72 bytes with no null characters.')];
    }
}
