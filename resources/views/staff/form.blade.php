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
                @foreach ($roles as $role)
                    <flux:select.option :value="$role" :selected="old('role', $selectedRole) === $role">{{ \App\Models\User::roleLabel($role) }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select :label="__('Status')" name="is_active">
                <flux:select.option value="1" :selected="(bool) old('is_active', $account->is_active)">{{ __('Active') }}</flux:select.option>
                <flux:select.option value="0" :selected="! (bool) old('is_active', $account->is_active)">{{ __('Disabled') }}</flux:select.option>
            </flux:select>
        </div>
        <flux:input :label="__('New password')" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72"
            :description="$account->exists ? __('Leave blank to keep the current password.') : __('Use at least 12 characters.')"
            :required="! $account->exists" viewable />
        <flux:input :label="__('Confirm password')" name="password_confirmation" type="password" autocomplete="new-password"
            maxlength="72" :required="! $account->exists" viewable />
        <flux:button type="submit" variant="primary">{{ __('Save staff account') }}</flux:button>
    </form>
</x-layout>
