@inject('business', 'App\Models\BusinessSetting')
<x-layout :title="__('Payments')">
    <header class="page-head"><h1>{{ __('Payments') }}</h1><flux:button href="{{ route('invoices.index') }}" icon="document-text">{{ __('Find an invoice') }}</flux:button></header>
    <section class="panel">
    @if($payments->count())
        <div class="table-wrap"><table><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Invoice') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Method') }}</th><th>{{ __('Reference') }}</th><th class="numeric">{{ __('Amount') }}</th></tr></thead>
            <tbody>@foreach($payments as $payment)
                <tr><td>{{ $payment->created_at->timezone($business->timezone)->translatedFormat('d M Y') }}</td><td><a href="{{ route('invoices.show', $payment->invoice) }}" class="text-link">{{ $payment->invoice->number() }}</a></td><td>{{ \App\Models\Customer::displayName($payment->invoice->customer) }}</td><td>{{ __($payment->method) }}</td><td>{{ $payment->reference ?? '—' }}</td><td class="numeric">@money($payment->amount_minor, $payment->invoice->currency)</td></tr>
            @endforeach</tbody>
        </table></div>{{ $payments->links() }}
    @else
        <div class="empty"><flux:icon.banknotes /><h2>{{ __('No payments yet') }}</h2><p>{{ __('Open an invoice to record the first payment.') }}</p></div>
    @endif
    </section>
    @if($refunds->total())
        <section class="panel padded mt-5"><h2>{{ __('Customer refunds') }}</h2>
            @foreach($refunds as $refund)<div class="stock-row"><span><a class="text-link" href="{{ route('invoices.show',$refund->invoice) }}">{{ $refund->invoice->number() }}</a> · {{ \App\Models\Customer::displayName($refund->invoice->customer) }}
                <small>{{ $refund->created_at->timezone($business->timezone)->translatedFormat('d M Y') }} · {{ __($refund->refund_method) }}</small></span><strong>@money($refund->refund_minor,$refund->invoice->currency)</strong></div>@endforeach
            {{ $refunds->links() }}
        </section>
    @endif
</x-layout>
