@php($title = ($record->kind === 'exchange' ? __('Exchange') : __('Credit note')).' #'.$record->id)
<x-layout :title="$title">
    <header class="page-head"><div><a class="back no-print" href="{{ route('invoices.show',$record->invoice) }}">← {{ $record->invoice->number() }}</a><h1>{{ $title }}</h1></div><flux:button class="no-print" icon="printer" onclick="window.print()">{{ __('Print document') }}</flux:button></header>
    <article class="panel padded space-y-5">
        <div class="form-pair"><div><h2>{{ $record->invoice->seller }}</h2><p class="whitespace-pre-line">{{ $record->invoice->seller_details['address'] ?? '' }}</p></div>
            <div><h2>{{ \App\Models\Customer::displayName($record->invoice->customer) }}</h2><p>{{ $record->invoice->customer_phone }}</p></div></div>
        <p>{{ $record->created_at->timezone($record->invoice->sellerTimezone())->translatedFormat('d F Y') }} · {{ __('Original invoice :number', ['number' => $record->invoice->number()]) }}</p>
        <div class="stock-row"><span>{{ $record->line->description }} × {{ $record->quantity }}<small>{{ $record->reason }}</small>
        @if($returnedSerial = $record->returnedSerial())<small>{{ __('Returned serial') }} · {{ $returnedSerial->number }}</small>@endif
        @if($record->replacement)<small>{{ __('Replacement serial') }} · {{ $record->replacement->number }}</small>@endif</span><strong>@money($record->credit_minor,$record->invoice->currency)</strong></div>
        @if($record->kind === 'credit')<dl class="invoice-totals">
            <div><dt>{{ __('Applied to invoice balance') }}</dt><dd>@money($record->credit_minor-$record->refund_minor,$record->invoice->currency)</dd></div>
            <div><dt>{{ __('Money refunded') }} {{ $record->refund_method ? '· '.__($record->refund_method) : '' }}</dt><dd>@money($record->refund_minor,$record->invoice->currency)</dd></div>
        </dl>@endif
    </article>
</x-layout>
