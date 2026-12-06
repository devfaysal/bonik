<x-layout :title="$customer->name">
    <header class="page-head"><div><a class="back" href="{{ route('customers.index') }}">{{ __('← Customers') }}</a>
        <h1>{{ $customer->name }}</h1><p class="muted">{{ __('Customer #:id', ['id' => $customer->id]) }} @if ($customer->phone) · {{ $customer->phone }} @endif</p></div>
        <div class="flex flex-wrap gap-2">
            @can('update', $customer)
                <flux:button href="{{ route('customers.edit', $customer) }}">{{ __('Edit customer') }}</flux:button>
            @endcan
            @can('create', App\Models\Quotation::class)
                <flux:button href="{{ route('quotes.create', ['customer_id' => $customer->id]) }}">{{ __('New quotation') }}</flux:button>
            @endcan
            @can('create', App\Models\Invoice::class)
                <flux:button href="{{ route('invoices.create', ['customer_id' => $customer->id]) }}" variant="primary">{{ __('New invoice') }}</flux:button>
            @endcan
        </div>
    </header>
    @if ($invoices !== null)
        <section class="panel"><div class="panel-head"><h2>{{ __('Sales invoices') }}</h2></div>
            <x-invoice-list :invoices="$invoices" />{{ $invoices->links() }}
        </section>
    @endif
    @if ($quotes !== null)
        <section class="panel mt-5"><div class="panel-head"><h2>{{ __('Quotations') }}</h2></div>
            @forelse ($quotes as $quote)
                <a class="stock-row" href="{{ route('quotes.show', $quote) }}"><span>{{ __('Quotation #:id', ['id' => $quote->id]) }}</span><strong>@money($quote->total_minor, $quote->currency)</strong></a>
            @empty
                <p class="empty">{{ __('No linked quotations.') }}</p>
            @endforelse
            {{ $quotes->links() }}
        </section>
    @endif
</x-layout>
