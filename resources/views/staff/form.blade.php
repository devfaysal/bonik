@php($title = $account->exists ? __('Edit staff account') : __('Add staff account'))
<x-layout :title="$title">
    <header class="page-head">
        <div><a class="back" href="{{ route('staff.index') }}">← {{ __('Staff') }}</a><h1>{{ $title }}</h1></div>
    </header>
    <form method="post" action="{{ $account->exists ? route('staff.update', $account) : route('staff.store') }}" class="panel form-panel space-y-5">
        @csrf
        @if ($account->exists) @method('put') @endif
        <flux:input :label="__('Name')" name="name" :value="old('name', $account->name)" maxlength="255" required />
        <flux:input :label="__('Email address')" name="email" type="email" :value="old('email', $account->email)" maxlength="255" required />
        <div class="form-pair">
            <flux:select :label="__('Role')" name="role">
                @foreach (\App\Models\User::ROLES as $role => $name)
                    <flux:select.option :value="$role" :selected="old('role', $selectedRole) === $role">{{ __($name) }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select :label="__('Status')" name="is_active">
                <flux:select.option value="1" :selected="(bool) old('is_active', $account->is_active)">{{ __('Active') }}</flux:select.option>
                <flux:select.option value="0" :selected="! (bool) old('is_active', $account->is_active)">{{ __('Disabled') }}</flux:select.option>
            </flux:select>
        </div>
        <dl class="space-y-2 text-sm">
            <div><dt class="font-semibold">{{ __('Cashier') }}</dt><dd>{{ __('Sales, customer payments, quotations, stock lookup and warranty intake.') }}</dd></div>
            <div><dt class="font-semibold">{{ __('Manager') }}</dt><dd>{{ __('Cashier access plus purchases, stock changes, returns and profit reports.') }}</dd></div>
            <div><dt class="font-semibold">{{ __('Administrator') }}</dt><dd>{{ __('Manager access plus staff accounts and business settings.') }}</dd></div>
        </dl>
        <flux:fieldset>
            <flux:legend>{{ __('Additional permissions') }}</flux:legend>
            <flux:description>{{ __('These permissions are added to the selected role.') }}</flux:description>
            <flux:checkbox.group>
                @php($grants = (array) old('permissions', $directGrants))
                @foreach (\App\Support\AccessControl::STAFF_GRANTS as $permission => $label)
                    <flux:checkbox name="permissions[]" :value="$permission" :label="__($label)" :checked="in_array($permission, $grants, true)" />
                @endforeach
            </flux:checkbox.group>
            <flux:error name="permissions" />
        </flux:fieldset>
        <flux:input :label="__('New password')" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72"
            :description="$account->exists ? __('Leave blank to keep the current password.') : __('Use at least 12 characters.')"
            :required="! $account->exists" viewable />
        <flux:input :label="__('Confirm password')" name="password_confirmation" type="password" autocomplete="new-password"
            maxlength="72" :required="! $account->exists" viewable />
        <flux:button type="submit" variant="primary">{{ __('Save staff account') }}</flux:button>
    </form>
</x-layout>
