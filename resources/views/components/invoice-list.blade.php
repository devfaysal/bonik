@props(['invoices'])
@if ($invoices->count())
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('Invoice') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Status') }}</th><th class="numeric">{{ __('Total') }}</th></tr></thead>
        <tbody>
        @foreach ($invoices as $invoice)
            <tr>
                <td><a class="text-link" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number() }}</a><small>{{ $invoice->created_at->timezone($invoice->sellerTimezone())->translatedFormat('d M Y') }}</small></td>
                <td>{{ \App\Models\Customer::displayName($invoice->customer) }}</td>
                <td><span @class(['pill', 'attention' => $invoice->status() !== 'Paid'])>{{ __($invoice->status()) }}</span></td>
                <td class="numeric">@money($invoice->total_minor, $invoice->currency)</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
@else
    <div class="empty"><flux:icon.document-text /><p>{{ __('No invoices to display.') }}</p></div>
@endif
