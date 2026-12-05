<x-layout :title="__('After-sales')">
    <header class="page-head"><h1>{{ __('After-sales') }}</h1></header>
    <form class="panel padded mb-5 flex flex-wrap items-end gap-3" action="{{ route('invoices.index') }}" method="get">
        <flux:input :label="__('Find a sale')" name="q" :placeholder="__('Customer phone, invoice or serial')" maxlength="100" required />
        <flux:button type="submit">{{ __('Find invoice') }}</flux:button></form>
    <section class="panel padded"><h2>{{ __('Warranty claims') }}</h2>
        @forelse($claims as $claim)<a class="stock-row" href="{{ route('service.show',$claim) }}"><span>{{ __('Claim #:id', ['id' => $claim->id]) }} · {{ $claim->sale->serial->number }}<small>{{ \App\Models\Customer::displayName($claim->sale->line->invoice->customer) }}</small></span><strong>{{ __($claim->status) }}</strong></a>
        @empty<p class="muted">{{ __('No claims recorded.') }}</p>@endforelse{{ $claims->links() }}
    </section><section class="panel padded mt-5"><h2>{{ __('Awaiting inspection') }}</h2>
        @forelse($inspections as $item)<div class="stock-row"><span>{{ $item->line->description }} × {{ $item->quantity }}<small>{{ $item->returnedSerial()?->number }} · {{ $item->reason }}</small></span>
        @can('release', $item)<form action="{{ route('service.release',$item) }}" method="post">@csrf<flux:button type="submit" size="sm">{{ __('Pass inspection and restock') }}</flux:button></form>@endcan</div>
        @empty<p class="muted">{{ __('No returned stock awaiting inspection.') }}</p>@endforelse{{ $inspections->links() }}
    </section>
</x-layout>
