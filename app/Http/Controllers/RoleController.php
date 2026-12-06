<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        if (Role::where('guard_name', AccessControl::GUARD)->doesntExist()) {
            AccessControl::sync();
        }

        return view('roles.index', [
            'roles' => Role::where('guard_name', AccessControl::GUARD)
                ->with('permissions')
                ->withCount('users')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        AccessControl::ensurePermissionsExist();

        return view('roles.form', [
            'role' => new Role,
            'assigned' => [],
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            AccessControl::ensurePermissionsExist();

            $role = new Role([
                'name' => $data['name'],
                'guard_name' => AccessControl::GUARD,
            ]);
            $role->save();
            $role->syncPermissions($data['permissions']);

            activity('roles')
                ->performedOn($role)
                ->event('created')
                ->withProperties([
                    'name' => $role->name,
                    'permissions' => array_values($data['permissions']),
                ])
                ->log('Role created');
        }, attempts: 3);

        return to_route('roles.index')->with('status', __('Role created.'));
    }

    public function edit(Role $role): View
    {
        AccessControl::ensurePermissionsExist();

        return view('roles.form', [
            'role' => $role,
            'assigned' => $role->permissions()->pluck('name')->all(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($role, $data) {
            AccessControl::ensurePermissionsExist();

            $locked = Role::lockForUpdate()->findOrFail($role->id);
            $previousName = $locked->name;
            $previousPermissions = $locked->permissions()->pluck('name')->sort()->values()->all();
            $nextPermissions = collect($data['permissions'])->sort()->values()->all();

            $nameChanged = $previousName !== $data['name'];
            $permissionsChanged = $previousPermissions !== $nextPermissions;

            if ($nameChanged) {
                $locked->name = $data['name'];
                $locked->save();
            }

            if ($permissionsChanged) {
                $locked->syncPermissions($nextPermissions);
            }

            if ($nameChanged || $permissionsChanged) {
                User::role($locked->name)->increment('session_version');
                app(PermissionRegistrar::class)->forgetCachedPermissions();

                activity('roles')
                    ->performedOn($locked)
                    ->event('updated')
                    ->withChanges([
                        'old' => ['name' => $previousName, 'permissions' => $previousPermissions],
                        'attributes' => ['name' => $locked->name, 'permissions' => $nextPermissions],
                    ])
                    ->log('Role updated');
            }
        }, attempts: 3);

        return to_route('roles.index')->with('status', __('Role updated.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        DB::transaction(function () use ($role) {
            $locked = Role::lockForUpdate()->findOrFail($role->id);
            if ($locked->users()->exists()) {
                throw ValidationException::withMessages([
                    'role' => __('Reassign staff members before deleting this role.'),
                ]);
            }

            $name = $locked->name;
            $locked->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            activity('roles')
                ->event('deleted')
                ->withProperties(['name' => $name])
                ->log('Role deleted');
        }, attempts: 3);

        return to_route('roles.index')->with('status', __('Role deleted.'));
    }
}
