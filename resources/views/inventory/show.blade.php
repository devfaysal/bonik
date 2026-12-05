@inject('business', 'App\Models\BusinessSetting')
<x-layout :title="$product->name">
    <header class="page-head">
        <div><a class="back" href="{{ route('inventory.index') }}">{{ __('← Inventory') }}</a><h1>{{ $product->name }}</h1><p class="muted">{{ $product->sku }}</p></div>
        <div class="flex flex-wrap gap-2">
            <flux:button href="{{ route('inventory.price-tags', $product) }}" icon="printer">{{ __('Price tags') }}</flux:button>
            @can('update', $product)
                <flux:button href="{{ route('inventory.edit', $product) }}" icon="pencil-square">{{ __('Edit product') }}</flux:button>
            @endcan
        </div>
    </header>
    <div class="metrics">
        @if($product->is_service)<article><div>{{ __('Item type') }}</div><strong>{{ __('Service') }}</strong></article>
        @else<article><div>{{ __('On hand') }}</div><strong>{{ number_format($product->stock) }}</strong><small>{{ __('Reorder level :count', ['count' => number_format($product->reorder_level)]) }}</small></article>@endif
        <article><div>{{ __('Selling price') }}</div><strong>@money($product->price_minor)</strong></article>
        @can('update', $product)
        <article><div>{{ __($product->usesAverageCost() ? 'Average unit cost' : 'Unit cost') }}</div><strong>@if ($product->displayedUnitCost() === null)<a href="{{ route('inventory.edit', $product) }}" class="text-link">{{ __('Set unit cost') }}</a>@else @money($product->displayedUnitCost()) @endif</strong></article>
        @endcan
    </div>
    @unless($product->is_service)
    <div @class(['dashboard-grid' => Gate::allows('adjustStock', $product)])>
        <section class="panel"><div class="panel-head"><h2>{{ __('Stock history') }}</h2></div>
            @if ($movements->count())
                <div class="table-wrap"><table><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Reason') }}</th><th class="numeric">{{ __('Quantity') }}</th></tr></thead>
                    <tbody>@foreach ($movements as $movement)
                        <tr><td>{{ $movement->created_at->timezone($business->timezone)->translatedFormat('d M Y') }}</td><td>{{ $movement->displayReason() }} @if($movement->invoice)<a class="text-link" href="{{ route('invoices.show', $movement->invoice) }}">{{ $movement->invoice->number() }}</a>@endif</td><td class="numeric">{{ sprintf('%+d', $movement->quantity) }}</td></tr>
                    @endforeach</tbody>
                </table></div>{{ $movements->links() }}
            @else
                <div class="empty"><flux:icon.archive-box /><p>{{ __('Record your first stock receipt.') }}</p></div>
            @endif
        </section>
        @can('adjustStock', $product)
        <form class="panel padded space-y-4" method="post" action="{{ route('inventory.adjust', $product) }}">@csrf
            <h2>{{ __('Adjust stock') }}</h2>
            <flux:input type="hidden" class="hidden!" name="submission_id" :value="old('submission_id', (string) Str::uuid())" />
            <flux:select :label="__('Movement')" name="direction">
                <flux:select.option value="in">{{ __('Receive stock') }}</flux:select.option>
                <flux:select.option value="out" :selected="old('direction') === 'out'">{{ __('Remove stock') }}</flux:select.option>
            </flux:select>
            <flux:input name="quantity" :label="__('Quantity')" type="number" min="1" max="999999" :value="old('quantity')" required />
            @if ($product->tracks_serials)
                <flux:textarea :label="__('Unit serial numbers')" name="serial_numbers" :description="__('Scan or enter one manufacturer serial per unit, one per line.')" rows="4" required>{{ old('serial_numbers') }}</flux:textarea>
            @endif
            <flux:input name="reason" :label="__('Reason or reference')" :placeholder="__('Supplier receipt, opening stock…')" :value="old('reason')" maxlength="255" required />
            <flux:button type="submit" variant="primary">{{ __('Record movement') }}</flux:button>
        </form>
        @endcan
    </div>
    @endunless
    @if ($product->tracks_serials)
        <section class="panel mt-5">
            <div class="panel-head"><h2>{{ __('Serial numbers') }}</h2></div>
            <form class="filter" method="get" action="{{ route('inventory.show', $product) }}">
                <flux:input name="serial" :aria-label="__('Find a serial number')" :placeholder="__('Exact serial number')" :value="$serialSearch" maxlength="100" />
                <flux:button type="submit">{{ __('Find unit') }}</flux:button>
                @if ($serialSearch !== '')<a class="text-link" href="{{ route('inventory.show', $product) }}">{{ __('Clear') }}</a>@endif
            </form>
            @if ($serials->count())
                <div class="table-wrap"><table>
                    <thead><tr><th>{{ __('Serial number') }}</th><th>{{ __('Status') }}</th><th>{{ __('Receipt or opening balance') }}</th><th>{{ __('Sale or removal') }}</th></tr></thead>
                    <tbody>@foreach ($serials as $serial)
                        <tr>
                            <td>{{ $serial->number }}</td><td>{{ __($serial->status()) }}</td>
                            <td>
                                @if ($receipt = $serial->purchaseLine?->purchase)
                                    @can('view', $receipt)
                                        <a class="text-link" href="{{ route('purchases.show', $receipt) }}">{{ $receipt->supplier->name }} · {{ $receipt->reference }}</a>
                                    @else
                                        {{ $receipt->reference }}
                                    @endcan
                                @else
                                    {{ $serial->receivedMovement?->displayReason() ?? __('Opening balance') }}
                                @endif
                                <small>{{ $serial->created_at->timezone($business->timezone)->translatedFormat('d M Y') }}</small>
                            </td>
                            <td>
                                @if ($invoice = $serial->outgoingMovement?->invoice)
                                    <a class="text-link" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number() }}</a><small>{{ \App\Models\Customer::displayName($invoice->customer) }}</small>
                                @else
                                    {{ $serial->outgoingMovement?->displayReason() ?? '—' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach</tbody>
                </table></div>
                {{ $serials->links() }}
            @else
                <p class="empty">{{ $serialSearch === '' ? __('Received units will appear here.') : __('No unit matches this serial number.') }}</p>
            @endif
        </section>
    @endif
</x-layout>
