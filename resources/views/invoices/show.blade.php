<x-layout :title="$invoice->number()">
    <header class="page-head"><div><a href="{{ route('invoices.index') }}" class="back no-print">{{ __('← Sales invoices') }}</a><p class="print-only">{{ $invoice->seller }} · {{ __('Sales invoice') }}</p><h1>{{ $invoice->number() }}</h1></div><flux:button class="no-print" icon="printer" onclick="window.print()">{{ __('Print invoice') }}</flux:button></header>
    <article class="panel invoice-sheet">
        <div class="invoice-parties">
            <div>
                @if ($invoice->seller_logo_id)
                    <img class="mb-3 h-12 max-w-40 object-contain" src="{{ route('business.logo', $invoice->seller_logo_id) }}" alt="{{ __(':business logo', ['business' => $invoice->seller]) }}">
                @endif
                <p class="eyebrow">{{ __('Billed to') }}</p><h2>{{ \App\Models\Customer::displayName($invoice->customer) }}</h2>
                @if ($invoice->customer_phone)<p>{{ $invoice->customer_phone }}</p>@endif
                <x-document-customer :document="$invoice" save-route="customers.from-invoice" />
                <p class="muted">{{ __('Issued by :business', ['business' => $invoice->seller]) }}</p>
                @if ($invoice->seller_details['address'] ?? null)
                    <p class="muted whitespace-pre-line">{{ $invoice->seller_details['address'] }}</p>
                @endif
                @if ($invoice->seller_details['phone'] ?? null)<p class="muted">{{ $invoice->seller_details['phone'] }}</p>@endif
                @if ($invoice->seller_details['email'] ?? null)<p class="muted">{{ $invoice->seller_details['email'] }}</p>@endif
            </div>
            <div><p>{{ $invoice->created_at->timezone($invoice->sellerTimezone())->translatedFormat('d F Y') }}</p><span @class(['pill', 'attention' => $invoice->status() !== 'Paid'])>{{ __($invoice->status()) }}</span></div>
        </div>
        <div class="table-wrap"><table><thead><tr><th>{{ __('Item') }}</th><th class="numeric">{{ __('Qty') }}</th><th class="numeric">{{ __('Unit price') }}</th><th class="numeric">{{ __('Amount') }}</th></tr></thead>
            <tbody>@foreach($invoice->lines as $line)
                <tr>
                    <td>{{ $line->description }}<small>{{ $line->sku }}</small>
                        @foreach ($line->serials as $serial)
                            <small class="break-all">{{ __('S/N') }} {{ $serial->number }} @if($serial->pivot->returned_at) · {{ __('Returned') }} @endif @if($serial->pivot->warranty_until) · {{ __('Warranty through :date', ['date' => $serial->pivot->warranty_until]) }} @endif</small>
                        @endforeach
                        @if (! $line->product?->is_service && (Gate::allows('create', App\Models\SaleReturn::class) || $line->serials->isNotEmpty()))
                            <a class="text-link no-print" href="{{ route('service.form', [$invoice, $line]) }}">{{ Gate::allows('create', App\Models\SaleReturn::class) ? __('Return or warranty') : __('Warranty') }}</a>
                        @endif
                    </td>
                    <td class="numeric">{{ $line->quantity }}</td><td class="numeric">@money($line->unit_price_minor, $invoice->currency)</td><td class="numeric">@money($line->amountMinor(), $invoice->currency)</td>
                </tr>
            @endforeach</tbody>
        </table></div>
        <dl class="invoice-totals"><div><dt>{{ __('Invoice total') }}</dt><dd>@money($invoice->total_minor, $invoice->currency)</dd></div><div><dt>{{ __('Amount paid') }}</dt><dd>@money($invoice->paidMinor(), $invoice->currency)</dd></div>@if($invoice->credited_minor)<div><dt>{{ __('Credits issued') }}</dt><dd>@money($invoice->credited_minor,$invoice->currency)</dd></div>@endif @if($invoice->refunded_minor)<div><dt>{{ __('Refunds paid') }}</dt><dd>@money($invoice->refunded_minor,$invoice->currency)</dd></div>@endif <div><dt>{{ __('Balance due') }}</dt><dd>@money($invoice->balanceMinor(), $invoice->currency)</dd></div></dl>
    </article>
    @if ($returns->isNotEmpty())
        <section class="panel padded mt-5"><h2>{{ __('Returns and credits') }}</h2>
            @foreach($returns as $record)
                <div class="stock-row"><span><a class="text-link" href="{{ route('service.document',$record) }}">{{ $record->kind === 'exchange' ? __('Exchange') : __('Credit note') }} #{{ $record->id }}</a> · {{ $record->line->description }} × {{ $record->quantity }}
                <small>{{ $record->reason }} · {{ $record->created_at->toDateString() }}</small>
                @if($returnedSerial = $record->returnedSerial())<small>{{ $returnedSerial->number }} @if($record->replacement) → {{ $record->replacement->number }} @endif</small>@endif</span>
                <span>@money($record->credit_minor,$invoice->currency)
                @if($record->refund_minor)<small>{{ __('Refunded by :method', ['method' => __($record->refund_method)]) }} · @money($record->refund_minor,$invoice->currency)</small>@endif</span></div>
            @endforeach
        </section>
    @endif
    @can('viewProfit', App\Models\Invoice::class)
        <x-sales-profit :title="__('Invoice profitability')" :profit="$profit" :currency="$invoice->currency" />
    @endcan
    <div class="dashboard-grid mt-6">
        <section class="panel"><div class="panel-head"><h2>{{ __('Payment history') }}</h2></div>
            @forelse ($invoice->payments as $payment)
                <div class="stock-row"><span>{{ __($payment->method) }}<small>{{ $payment->created_at->timezone($invoice->sellerTimezone())->translatedFormat('d M Y') }} {{ $payment->reference }}</small></span><strong class="numeric">@money($payment->amount_minor, $invoice->currency)</strong></div>
            @empty
                <p class="empty">{{ __('No payments recorded.') }}</p>
            @endforelse
        </section>
        @if ($invoice->balanceMinor() > 0 && Gate::allows('create', App\Models\Payment::class))
        <form class="panel padded space-y-4 no-print" method="post" action="{{ route('payments.store', $invoice) }}">@csrf
            <h2>{{ __('Record payment') }}</h2>
            <flux:input type="hidden" class="hidden!" name="submission_id" :value="old('submission_id', (string) Str::uuid())" />
            <flux:input :label="__('Amount (:currency)', ['currency' => $invoice->currency])" name="amount" type="number" min="0.01" step="0.01" :value="old('amount')" required />
            <flux:select name="method" :label="__('Payment method')">
                @foreach (\App\Models\Payment::METHODS as $method)
                    <flux:select.option :value="$method" :selected="old('method') === $method">{{ __($method) }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input name="reference" :label="__('Reference (optional)')" :value="old('reference')" maxlength="255" />
            <flux:button type="submit" variant="primary">{{ __('Save payment') }}</flux:button>
        </form>
        @endif
    </div>
</x-layout>
