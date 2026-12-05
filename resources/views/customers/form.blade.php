@php($title = $customer->exists ? __('Edit customer') : __('Add customer'))
<x-layout :title="$title">
    <header class="page-head"><div><a class="back" href="{{ route('customers.index') }}">{{ __('← Customers') }}</a><h1>{{ $title }}</h1></div></header>
    <form class="panel form-panel space-y-5" method="post" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
        @csrf @if($customer->exists) @method('put') @endif
        <flux:input :label="__('Customer name')" name="name" autocomplete="name" maxlength="255" :value="old('name', $customer->name)" required />
        <flux:input :label="__('Phone (optional)')" name="phone" type="tel" autocomplete="tel" maxlength="40" :value="old('phone', $customer->phone)" />
        <flux:button type="submit" variant="primary">{{ __('Save customer') }}</flux:button>
    </form>
</x-layout>
