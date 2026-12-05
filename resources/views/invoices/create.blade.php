<x-layout :title="__('New invoice')">
    <header class="page-head"><div><a class="back" href="{{ route('invoices.index') }}">{{ __('← Sales invoices') }}</a><h1>{{ __('New invoice') }}</h1></div></header>
    <livewire:invoice-editor />
</x-layout>
