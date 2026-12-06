<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class StaffAccountRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (Role::where('guard_name', AccessControl::GUARD)->doesntExist()) {
            AccessControl::sync();
        }
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($staff)],
            'role' => [
                'required',
                'string',
                Rule::exists(config('permission.table_names.roles', 'roles'), 'name')
                    ->where('guard_name', AccessControl::GUARD),
            ],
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
