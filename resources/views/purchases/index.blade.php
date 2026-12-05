<x-layout :title="__('Purchases')">
    <header class="page-head"><h1>{{ __('Purchases') }}</h1><flux:button href="{{ route('purchases.create') }}" variant="primary" icon="plus">{{ __('Receive purchase') }}</flux:button></header>
    <section class="panel"><div class="table-wrap"><table><thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Bill') }}</th><th>{{ __('Receipt total') }}</th><th>{{ __('Bill balance') }}</th></tr></thead><tbody>
    @forelse($purchases as $purchase)
        <tr><td><a class="text-link" href="{{ route('purchases.show',$purchase) }}">{{ $purchase->reference }}</a></td><td>{{ $purchase->supplier->name }}</td><td>{{ $purchase->bill_number ?? __('Awaiting bill') }}</td><td>@money($purchase->total_minor,$purchase->currency)</td><td>@if($purchase->billed_at) @money($purchase->total_minor-$purchase->paid_minor,$purchase->currency) @else — @endif</td></tr>
    @empty<tr><td colspan="5">{{ __('No purchases received.') }}</td></tr>@endforelse
    </tbody></table></div>{{ $purchases->links() }}</section>
</x-layout>
