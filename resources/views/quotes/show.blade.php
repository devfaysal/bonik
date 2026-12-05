<x-layout :title="__('Quotation #:id', ['id' => $quote->id])">
    <header class="page-head"><div><a class="back no-print" href="{{ route('quotes.index') }}">{{ __('← Quotations') }}</a><h1>{{ __('Quotation #:id', ['id' => $quote->id]) }}</h1></div><flux:button class="no-print" icon="printer" onclick="window.print()">{{ __('Print quotation') }}</flux:button></header>
    <section class="panel padded space-y-4"><div class="form-pair"><div><p class="muted">{{ __('Prepared by') }}</p><h2>{{ $quote->seller_details['name'] }}</h2><p class="whitespace-pre-line">{{ $quote->seller_details['address'] }}</p><p>{{ $quote->seller_details['phone'] }} {{ $quote->seller_details['email'] }}</p></div><div><p class="muted">{{ __('Prepared for') }}</p><h2>{{ \App\Models\Customer::displayName($quote->customer) }}</h2><p>{{ $quote->customer_phone }}</p><p>{{ $quote->site }}</p><x-document-customer :document="$quote" save-route="customers.from-quote" /></div></div><p>{{ __('Valid through :date', ['date' => $quote->valid_until]) }}</p>
        <div class="table-wrap"><table><thead><tr><th>{{ __('Item') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Unit price') }}</th><th>{{ __('Amount') }}</th></tr></thead><tbody>@foreach($quote->lines as $line)
            <tr><td>{{ $line['name'] }}<small>{{ $line['sku'] }}</small></td><td>{{ $line['quantity'] }}</td><td>@money($line['price'],$quote->currency)</td><td>@money($line['price']*$line['quantity'],$quote->currency)</td></tr>
        @endforeach</tbody></table></div><div class="total-row"><strong>{{ __('Total') }}</strong><strong>@money($quote->total_minor,$quote->currency)</strong></div>
    </section><div class="no-print mt-5"><x-form-errors />
    @if($quote->invoice_id)<flux:button href="{{ route('invoices.show',$quote->invoice_id) }}">{{ __('View issued invoice') }}</flux:button>
    @elseif(!$quote->accepted_at)<form method="post" action="{{ route('quotes.accept',$quote) }}">@csrf<flux:button type="submit" variant="primary">{{ __('Record customer acceptance') }}</flux:button></form>
    @else<form class="panel padded space-y-5" method="post" action="{{ route('quotes.convert',$quote) }}">@csrf<h2>{{ __('Fulfil accepted quotation') }}</h2>
        <p class="muted">{{ __('Enter the quantities supplied. Issuing the invoice closes this quotation.') }}</p>
        @foreach($quote->lines as $i=>$line)<fieldset class="space-y-3"><legend class="font-semibold">{{ $line['name'] }}</legend>
            <flux:input :label="__('Supplied quantity')" type="number" name="lines[{{ $i }}][quantity]" error:name="lines.{{ $i }}.quantity" min="0" :max="$line['quantity']" :value="old('lines.'.$i.'.quantity',$line['quantity'])" required />
            @if($products[$line['product_id']]->tracks_serials)<flux:textarea :label="__('Supplied serial numbers')" name="lines[{{ $i }}][serial_numbers]" error:name="lines.{{ $i }}.serial_numbers" rows="2">{{ old('lines.'.$i.'.serial_numbers') }}</flux:textarea>@endif
        </fieldset>@endforeach
        <flux:button type="submit" variant="primary">{{ __('Issue invoice') }}</flux:button>
    </form>@endif</div>
</x-layout>
