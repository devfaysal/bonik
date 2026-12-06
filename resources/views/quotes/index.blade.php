<x-layout :title="__('Quotations')">
    <header class="page-head"><h1>{{ __('Quotations') }}</h1>@can('create', App\Models\Quotation::class)<flux:button href="{{ route('quotes.create') }}" variant="primary" icon="plus">{{ __('New quotation') }}</flux:button>@endcan</header>
    <section class="panel"><div class="table-wrap"><table><thead><tr><th>{{ __('Quotation') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Status') }}</th><th>{{ __('Total') }}</th></tr></thead><tbody>
    @forelse($quotes as $quote)<tr><td><a class="text-link" href="{{ route('quotes.show',$quote) }}">{{ __('Quote #:id', ['id' => $quote->id]) }}</a></td><td>{{ \App\Models\Customer::displayName($quote->customer) }}</td><td>{{ $quote->invoice_id ? __('Invoiced') : ($quote->accepted_at ? __('Accepted') : __('Quoted')) }}</td><td>@money($quote->total_minor,$quote->currency)</td></tr>
    @empty<tr><td colspan="4">{{ __('No quotations yet.') }}</td></tr>@endforelse</tbody></table></div>{{ $quotes->links() }}</section>
    <section class="panel padded mt-5"><h2>{{ __('Reusable kits') }}</h2>
        @forelse($kits as $kit)<div class="stock-row"><span>{{ $kit->name }}</span>@can('create', App\Models\Quotation::class)<a class="text-link" href="{{ route('quotes.create',['kit'=>$kit->id]) }}">{{ __('Quote this kit') }}</a>@endcan</div>
        @empty<p class="muted">{{ __('Build a kit from the items on a new quotation.') }}</p>@endforelse
    </section>
</x-layout>
