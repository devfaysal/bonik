<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['permissions' => []]);

        /** @var Role|null $role */
        $role = $this->route('role');
        if ($role !== null && array_key_exists($role->name, User::ROLES)) {
            $this->merge(['name' => $role->name]);

            return;
        }

        if ($this->filled('name')) {
            $this->merge(['name' => Str::slug((string) $this->input('name'))]);
        }
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        /** @var Role|null $role */
        $role = $this->route('role');
        $table = config('permission.table_names.roles', 'roles');

        return [
            'name' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($table, 'name')
                    ->where('guard_name', AccessControl::GUARD)
                    ->ignore($role?->id),
            ],
            'permissions' => ['present', 'array', 'list', 'max:'.count(AccessControl::PERMISSIONS)],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(array_keys(AccessControl::PERMISSIONS))],
        ];
    }
}
