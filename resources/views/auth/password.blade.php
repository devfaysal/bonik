<x-layout :title="__('Change password')">
    <header class="page-head"><h1>{{ __('Change password') }}</h1></header>
    <form method="post" action="{{ route('account.password.update') }}" class="panel form-panel space-y-5">
        @csrf
        @method('put')
        <flux:input :label="__('Current password')" name="current_password" type="password" autocomplete="current-password" required viewable />
        <flux:input :label="__('New password')" name="password" type="password" autocomplete="new-password"
            minlength="12" maxlength="72" :description="__('Use at least 12 characters.')" required viewable />
        <flux:input :label="__('Confirm password')" name="password_confirmation" type="password" autocomplete="new-password" required viewable />
        <flux:button type="submit" variant="primary">{{ __('Change password') }}</flux:button>
    </form>
</x-layout>
