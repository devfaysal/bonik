<x-layout :title="__('Sales invoices')">
    <header class="page-head"><h1>{{ __('Sales invoices') }}</h1>@can('create', App\Models\Invoice::class)<flux:button href="{{ route('invoices.create') }}" variant="primary" icon="plus">{{ __('New invoice') }}</flux:button>@endcan</header>
    <section class="panel">
        <form class="filter" method="get" action="{{ route('invoices.index') }}"><flux:input :aria-label="__('Search invoices')" name="q" :placeholder="__('Customer, phone, invoice or serial')" :value="$query" icon="magnifying-glass" /><flux:button type="submit">{{ __('Search') }}</flux:button>
            @if($query !== '')<a href="{{ route('invoices.index') }}" class="text-link">{{ __('Clear') }}</a>@endif
        </form>
        <x-invoice-list :invoices="$invoices" />{{ $invoices->links() }}
    </section>
</x-layout>
