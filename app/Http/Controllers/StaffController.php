<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffAccountRequest;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('staff.index', ['staff' => User::with('roles')->orderBy('name')->orderBy('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('staff.form', [
            'account' => new User,
            'selectedRole' => 'cashier',
            'roles' => $this->availableRoles(),
        ]);
    }

    public function store(StaffAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data) {
            abort_unless(User::lockForUpdate()->findOrFail($request->user()->id)->can('create', User::class), 403);
            $role = $data['role'];
            unset($data['role']);

            $account = (new User)->forceFill($data);
            $account->save();
            $account->syncRoles([AccessControl::ensureRoleExists($role)]);

            activity('staff')
                ->performedOn($account)
                ->event('role_assigned')
                ->withProperties(['role' => $role])
                ->log('Staff role assigned');
        }, attempts: 3);

        return to_route('staff.index')->with('status', __('Staff account created.'));
    }

    public function edit(Request $request, User $staff): View
    {
        abort_if($request->user()->is($staff), 403);

        return view('staff.form', [
            'account' => $staff,
            'selectedRole' => $staff->roleName() ?? 'cashier',
            'roles' => $this->availableRoles(),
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
            unset($data['role']);
            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            }

            $previousRole = $account->roleName();
            $roleChanged = ! $account->hasRole($role) || $account->roles->count() !== 1;
            $passwordReset = array_key_exists('password', $data);

            $account->forceFill($data);
            if ($roleChanged || $account->isDirty(['is_active', 'password'])) {
                $account->session_version++;
            }
            $account->save();
            if ($roleChanged) {
                $account->syncRoles([AccessControl::ensureRoleExists($role)]);
                activity('staff')
                    ->performedOn($account)
                    ->event('role_changed')
                    ->withChanges([
                        'old' => ['role' => $previousRole],
                        'attributes' => ['role' => $role],
                    ])
                    ->log('Staff role changed');
            }
            if ($passwordReset) {
                activity('staff')
                    ->performedOn($account)
                    ->event('password_reset')
                    ->log('Staff password reset');
            }
        }, attempts: 3);

        return to_route('staff.index')->with('status', __('Staff account updated.'));
    }

    /** @return list<string> */
    private function availableRoles(): array
    {
        if (Role::where('guard_name', AccessControl::GUARD)->doesntExist()) {
            AccessControl::sync();
        }

        return Role::where('guard_name', AccessControl::GUARD)->orderBy('name')->pluck('name')->all();
    }
}
