<div>
@if ($products->isEmpty())
    <section class="panel empty"><flux:icon.archive-box /><h2>{{ __('Add a product first') }}</h2><p>{{ __('Receive stock before issuing a sales invoice.') }}</p><flux:button href="{{ route('inventory.create') }}" variant="primary">{{ __('Add product') }}</flux:button></section>
@else
    <form class="panel padded mb-4 flex flex-wrap items-start gap-3" x-data="{ code: '' }"
        x-on:submit.prevent="$wire.scan(code); code = ''; $refs.reader.focus()">
        <div class="flex-1 min-w-44">
            <flux:input name="scanCode" :aria-label="__('Scan product barcode')" :placeholder="__('Scan or enter a product barcode')" x-model="code" x-ref="reader" maxlength="64" autocomplete="off" required />
            <flux:error name="scanCode" />
        </div>
        <flux:button type="submit">{{ __('Add scanned item') }}</flux:button>
    </form>
    <form wire:submit="save" class="panel padded space-y-6">
        @if ($customers !== null)
            <x-customer-select :customers="$customers" wire:model.live="customerId" />
        @endif
        @if (blank($customerId))
            <div class="space-y-3">
                <div class="form-pair">
                    <flux:input wire:model="customer" :label="__('Customer name')" :placeholder="__('Walk-in customer')" maxlength="255" />
                    <flux:input wire:model="customerPhone" :label="__('Customer phone')" type="tel" maxlength="40" />
                </div>
                @can('create', App\Models\Customer::class)
                    <flux:checkbox wire:model="saveCustomer" :label="__('Save customer for future sales')" />
                @endcan
            </div>
        @endif
        <div><h2>{{ __('Invoice items') }}</h2>
        @foreach ($lines as $key => $line)
            <div class="line-editor" wire:key="invoice-line-{{ $key }}">
                <flux:field>
                    <flux:label>{{ __('Product') }}</flux:label>
                    <flux:select variant="listbox" searchable :placeholder="__('Select a product')"
                        wire:model.live="lines.{{ $key }}.product_id" aria-describedby="product-error-{{ $key }}">
                        @foreach ($products as $product)
                            <flux:select.option value="{{ $product->id }}" :disabled="! $product->is_service && $product->stock == 0">{{ $product->name }} · {{ $product->sku }} · @money($product->price_minor, $currency) · {{ $product->is_service ? __('Service') : __(':count on hand', ['count' => $product->stock]) }} @if(Gate::allows('create', App\Models\Product::class) && $product->displayedUnitCost() === null) · {{ __('Unit cost missing') }} @endif</flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Quantity') }}</flux:label>
                    <flux:input type="number" min="1" max="9999" wire:model.live.debounce.300ms="lines.{{ $key }}.quantity"
                        aria-describedby="quantity-error-{{ $key }}" required />
                </flux:field>
                <span class="numeric line-total">@money($amounts[$key], $currency)</span>
                @if(count($lines) > 1)<flux:button icon="trash" variant="ghost" :aria-label="__('Remove item')" wire:click="removeLine('{{ $key }}')" />@endif
                @if ($products->get((int) ($line['product_id'] ?? 0))?->tracks_serials)
                    <div class="col-span-full">
                        <flux:textarea :label="__('Unit serial numbers')" wire:model="lines.{{ $key }}.serial_numbers"
                            :description="__('Scan or enter the serial on each unit being sold, one per line.')" rows="2" />
                    </div>
                @endif
                <flux:error name="lines.{{ $key }}.product_id" id="product-error-{{ $key }}" class="col-span-full mt-0!" />
                <flux:error name="lines.{{ $key }}.quantity" id="quantity-error-{{ $key }}" class="col-span-full mt-0!" />
                <flux:error name="lines.{{ $key }}" :deep="false" class="col-span-full mt-0!" />
            </div>
        @endforeach
        <flux:error name="lines" :deep="false" />
        <flux:button icon="plus" size="sm" wire:click="addLine" :disabled="count($lines) >= 50">{{ __('Add line') }}</flux:button></div>
        <div class="total-row"><h2>{{ __('Invoice total') }}</h2><strong>@money(array_sum($amounts), $currency)</strong></div>
        <flux:button type="submit" variant="primary" icon="check">{{ __('Issue invoice') }}</flux:button>
    </form>
@endif
</div>
