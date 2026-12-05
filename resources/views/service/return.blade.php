<x-layout :title="$line->description.' · '.__('After-sales')">
    <header class="page-head"><div><a class="back" href="{{ route('invoices.show',$invoice) }}">← {{ $invoice->number() }}</a><h1>{{ $line->description }}</h1><p>{{ \App\Models\Customer::displayName($invoice->customer) }} · {{ $invoice->customer_phone }}</p></div></header>
    <flux:error name="submission_id" />
    @foreach($line->sales as $sale)
        <section class="panel padded mb-4 space-y-3"><h2>{{ __('S/N') }} {{ $sale->serial->number }}</h2><p>{{ __('Customer warranty through :date', ['date' => $sale->warranty_until ?? '—']) }} @if($sale->warranty_until) · {{ $sale->warranty_until >= now($invoice->sellerTimezone())->toDateString() ? __('In coverage') : __('Expired') }} @endif</p>
            <p>{{ __('Supplier') }} · {{ $sale->serial->purchaseLine?->purchase->supplier->name ?? __('Unknown') }} · {{ __('Coverage through :date', ['date' => $sale->serial->purchaseLine?->supplier_warranty_until ?? '—']) }}</p>
            @if($sale->returned_at)<p>{{ __('Returned :date', ['date' => $sale->returned_at]) }}</p>
            @else<form method="post" action="{{ route('service.claim',$sale) }}" class="space-y-3">@csrf<x-submission-token />
                <flux:textarea :label="__('Issue reported')" rows="2" name="issue" maxlength="1000" required>{{ old('issue') }}</flux:textarea>
                <flux:button type="submit">{{ __('Open claim for this unit') }}</flux:button>
            </form>@endif
        </section>
    @endforeach
    @can('create', App\Models\SaleReturn::class)
    <form class="panel padded space-y-4" action="{{ route('service.return',[$invoice,$line]) }}" method="post">@csrf<x-submission-token />
        <h2>{{ __('Return or exchange') }}</h2>
        <p class="muted">{{ __('Sold at :price per unit. The invoice has :balance remaining to pay.', ['price' => \App\Support\Money::format($line->unit_price_minor, $invoice->currency), 'balance' => \App\Support\Money::format($invoice->balanceMinor(), $invoice->currency)]) }}</p>
        <div class="form-pair"><flux:select :label="__('Action')" name="kind"><flux:select.option value="credit">{{ __('Issue credit') }}</flux:select.option>
            @if($line->sales->isNotEmpty())<flux:select.option value="exchange" :selected="old('kind')==='exchange'">{{ __('Exchange for the same model') }}</flux:select.option>@endif</flux:select>
            <flux:select :label="__('Returned condition')" name="condition"><flux:select.option value="inspection">{{ __('Hold for inspection') }}</flux:select.option><flux:select.option value="resellable" :selected="old('condition')==='resellable'">{{ __('Ready for resale') }}</flux:select.option></flux:select></div>
        <flux:input :label="__('Return quantity')" type="number" name="quantity" min="1" :max="$product->tracks_serials ? 1 : $line->quantity" :value="old('quantity',1)" required />
        @if($product->tracks_serials)
            <flux:input :label="__('Returned serial number')" name="serial" :value="old('serial')" maxlength="100" required
                :description="$line->sales->isEmpty() ? __('This sale predates serial tracking. Scan or enter the serial on the returned unit.') : null" />
            @if($line->sales->isNotEmpty())
                <flux:input :label="__('Replacement serial for an exchange')" name="replacement" :value="old('replacement')" maxlength="100" />
            @endif
        @endif
        <flux:input :label="__('Return reason')" name="reason" :value="old('reason')" maxlength="255" required />
        <flux:select :label="__('Refund payment method')" name="refund_method" :description="__('Posting records any credit beyond the unpaid balance as money paid back. Select the method used for that payout.')">
            <flux:select.option value="">{{ __('No money paid back') }}</flux:select.option>@foreach(\App\Models\Payment::METHODS as $method)<flux:select.option :value="$method" :selected="old('refund_method')===$method">{{ __($method) }}</flux:select.option>@endforeach
        </flux:select><flux:button type="submit" variant="primary">{{ __('Post return') }}</flux:button>
    </form>
    @endcan
</x-layout>
