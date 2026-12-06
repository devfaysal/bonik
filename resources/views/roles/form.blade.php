@php($title = $role->exists ? __('Edit role') : __('Add role'))
@php($isBuiltIn = $role->exists && array_key_exists($role->name, \App\Models\User::ROLES))
<x-layout :title="$title">
    <header class="page-head">
        <div><a class="back" href="{{ route('roles.index') }}">← {{ __('Roles & permissions') }}</a><h1>{{ $title }}</h1></div>
    </header>
    <form method="post" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}" class="panel form-panel space-y-5">
        @csrf
        @if ($role->exists) @method('put') @endif
        <flux:input :label="__('Role name')" name="name" :value="old('name', $role->name)" maxlength="64"
            :readonly="$isBuiltIn"
            :description="$isBuiltIn ? __('Built-in role names cannot be changed.') : __('Use lowercase letters, numbers, or hyphens (e.g. stock-clerk).')"
            required />
        <flux:fieldset>
            <flux:legend>{{ __('Permissions') }}</flux:legend>
            <flux:description>{{ __('All active staff can process sales, customer payments, quotations, and warranty intake.') }}</flux:description>
            <flux:checkbox.group>
                @php($selected = (array) old('permissions', $assigned))
                @foreach (\App\Support\AccessControl::PERMISSIONS as $permission => $label)
                    <flux:checkbox name="permissions[]" :value="$permission" :label="__($label)" :checked="in_array($permission, $selected, true)" />
                @endforeach
            </flux:checkbox.group>
            <flux:error name="permissions" />
        </flux:fieldset>
        <flux:button type="submit" variant="primary">{{ __('Save role') }}</flux:button>
    </form>
</x-layout>
