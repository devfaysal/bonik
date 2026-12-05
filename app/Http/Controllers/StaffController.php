<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffAccountRequest;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('staff.index', ['staff' => User::with('roles')->orderBy('name')->orderBy('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('staff.form', ['account' => new User, 'selectedRole' => 'cashier', 'directGrants' => []]);
    }

    public function store(StaffAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data) {
            abort_unless(User::lockForUpdate()->findOrFail($request->user()->id)->can('create', User::class), 403);
            $role = $data['role'];
            $permissions = $data['permissions'];
            unset($data['role'], $data['permissions']);

            $account = (new User)->forceFill($data);
            $account->save();
            $account->syncRoles([AccessControl::ensureRoleExists($role)]);
            $account->syncPermissions($permissions);
        }, attempts: 3);

        return to_route('staff.index')->with('status', __('Staff account created.'));
    }

    public function edit(Request $request, User $staff): View
    {
        abort_if($request->user()->is($staff), 403);

        return view('staff.form', [
            'account' => $staff,
            'selectedRole' => $staff->roleName() ?? 'cashier',
            'directGrants' => $staff->getDirectPermissions()->pluck('name')->all(),
        ]);
    }

    public function update(StaffAccountRequest $request, User $staff): RedirectResponse
    {
        $operator = $request->user();
        abort_if($operator->is($staff), 403);
        $data = $request->validated();

        DB::transaction(function () use ($operator, $staff, $data) {
            $accounts = User::whereKey([$operator->id, $staff->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($accounts[$operator->id]->can('update', $accounts[$staff->id]), 403);

            $account = $accounts[$staff->id];
            $role = $data['role'];
            $permissions = $data['permissions'];
            unset($data['role'], $data['permissions']);
            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            }

            $roleChanged = ! $account->hasRole($role) || $account->roles->count() !== 1;
            $directPermissions = $account->getDirectPermissions()->pluck('name');
            $editable = array_keys(AccessControl::STAFF_GRANTS);
            $previousGrants = $directPermissions->intersect($editable);
            $permissionsChanged = $previousGrants->diff($permissions)->isNotEmpty()
                || collect($permissions)->diff($previousGrants)->isNotEmpty();

            $account->forceFill($data);
            if ($roleChanged || $permissionsChanged || $account->isDirty(['is_active', 'password'])) {
                $account->session_version++;
            }
            $account->save();
            if ($roleChanged) {
                $account->syncRoles([AccessControl::ensureRoleExists($role)]);
            }
            if ($permissionsChanged) {
                $account->syncPermissions($directPermissions->diff($editable)->concat($permissions)->all());
            }
        }, attempts: 3);

        return to_route('staff.index')->with('status', __('Staff account updated.'));
    }
}
