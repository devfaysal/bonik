<x-layout :title="__('Purchase :reference', ['reference' => $purchase->reference])">
    <header class="page-head"><div><a class="back" href="{{ route('purchases.index') }}">{{ __('← Purchases') }}</a><h1>{{ $purchase->reference }}</h1><p>{{ $purchase->supplier->name }}</p></div></header>
    <section class="panel padded"><h2>{{ __('Receipt #:id', ['id' => $purchase->id]) }}</h2><div class="table-wrap"><table><thead><tr><th>{{ __('Item') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Unit cost') }}</th><th>{{ __('Supplier warranty through') }}</th></tr></thead><tbody>
    @foreach($purchase->lines as $line)<tr><td>{{ $line->description }} @foreach($line->serials as $serial)<small>{{ $serial->number }}</small>@endforeach</td><td>{{ $line->quantity }}</td><td>@money($line->unit_cost_minor,$purchase->currency)</td><td>{{ $line->supplier_warranty_until ?? '—' }}</td></tr>@endforeach
    </tbody></table></div><div class="total-row"><strong>{{ __('Receipt total') }}</strong><strong>@money($purchase->total_minor,$purchase->currency)</strong></div></section>
    <div class="dashboard-grid mt-5"><section class="panel padded space-y-3"><h2>{{ __('Supplier bill') }}</h2>
        @if($purchase->billed_at)<p>{{ $purchase->bill_number }}</p><strong>{{ __('Balance due') }} · @money($purchase->total_minor-$purchase->paid_minor,$purchase->currency)</strong>
        @else<form action="{{ route('purchases.bill',$purchase) }}" method="post" class="space-y-3">@csrf
            <flux:input :label="__('Supplier bill number')" name="bill_number" :value="old('bill_number')" maxlength="100" required />
            <flux:button type="submit">{{ __('Post bill for receipt total') }}</flux:button></form>@endif
    </section>
    @if($purchase->billed_at && $purchase->paid_minor<$purchase->total_minor)
        <form class="panel padded space-y-3" action="{{ route('purchases.pay',$purchase) }}" method="post">@csrf<x-submission-token />
            <h2>{{ __('Supplier payment') }}</h2><flux:input :label="__('Amount')" type="number" step=".01" min=".01" name="amount" :value="old('amount')" required />
            <flux:select name="method" :label="__('Payment method')">@foreach(\App\Models\Payment::METHODS as $method)<flux:select.option :value="$method">{{ __($method) }}</flux:select.option>@endforeach</flux:select>
            <flux:input :label="__('Payment reference')" name="reference" :value="old('reference')" maxlength="255" />
            <flux:button type="submit" variant="primary">{{ __('Record supplier payment') }}</flux:button>
        </form>
    @endif</div>
    @if($payments->isNotEmpty())<section class="panel padded mt-5"><h2>{{ __('Supplier payment history') }}</h2>@foreach($payments as $payment)<div class="stock-row"><span>{{ __($payment->method) }} · {{ $payment->reference }}<small>{{ $payment->created_at }}</small></span><strong>@money($payment->amount_minor,$purchase->currency)</strong></div>@endforeach</section>@endif
</x-layout>
