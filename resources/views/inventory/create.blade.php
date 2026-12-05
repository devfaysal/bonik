@inject('business', 'App\Models\BusinessSetting')
<x-layout :title="$product->exists ? __('Edit product') : __('Add product')">
    <header class="page-head"><div><a class="back" href="{{ route('inventory.index') }}">{{ __('← Inventory') }}</a><h1>{{ $product->exists ? __('Edit product') : __('Add product') }}</h1></div></header>
    <form method="post" action="{{ $product->exists ? route('inventory.update', $product) : route('inventory.store') }}" class="panel form-panel space-y-5" x-data="{ service: @js((bool) old('is_service', $product->is_service)) }">
        @csrf @if($product->exists) @method('put') @endif
        <flux:input :label="__('Product name')" name="name" :value="old('name', $product->name)" required maxlength="255" />
        <flux:input :label="__('SKU')" name="sku" :value="old('sku', $product->sku)" required maxlength="64" />
        <flux:input :label="__('Supplier barcode (optional)')" name="supplier_barcode" :description="__('Scan the code on the packaging. Bonik also provides its own code for printed tags.')" :value="old('supplier_barcode', $product->supplier_barcode)" maxlength="64" autocomplete="off" />
        @unless ($product->exists)
            <flux:checkbox x-model="service" name="is_service" value="1" :checked="(bool) old('is_service')" :label="__('Service or installation labour')" />
        @endunless
        <div x-show="!service" x-cloak class="space-y-4">
            <flux:input :label="__('Customer warranty (months from sale)')" name="warranty_months" type="number" min="0" max="120" :value="old('warranty_months',$product->warranty_months ?? 0)" :description="__('Applies to serialized units. Use 0 for no recorded coverage.')" />
            @if ($product->tracks_serials)
                <p class="muted">{{ __('Serial tracking is enabled. Each unit is identified on stock movements and invoices.') }}</p>
            @else
                <div class="space-y-3" x-data="{ tracking: @js((bool) old('tracks_serials')) }">
                    <flux:checkbox name="tracks_serials" value="1" x-model="tracking" :checked="(bool) old('tracks_serials')" :label="__('Track individual serial numbers')" />
                    @if ($product->stock > 0)
                        <div x-show="tracking" x-cloak>
                            <flux:textarea :label="__('Serial numbers for current stock')" name="opening_serials"
                                :description="__('Enter the serial numbers of all :count units on hand, one per line. This keeps the current stock balance.', ['count' => $product->stock])"
                                rows="4">{{ old('opening_serials') }}</flux:textarea>
                        </div>
                    @endif
                </div>
            @endif
        </div>
        <div class="form-pair">
            <flux:input :label="__('Selling price (:currency)', ['currency' => $business->currency])" type="number" min="0.01" step="0.01" max="9999999.99" name="price" :value="old('price', $product->exists ? number_format($product->price_minor / 100, 2, '.', '') : '')" required />
            <flux:input :label="__('Unit cost (:currency)', ['currency' => $business->currency])" type="number" min="0" step="0.01" max="9999999.99" name="unit_cost" :description="$product->usesAverageCost() ? __('Used for manual stock additions. Purchase receipts set the cost of the units received.') : null" :value="old('unit_cost', $product->unit_cost_minor !== null ? number_format($product->unit_cost_minor / 100, 2, '.', '') : '')" required />
        </div>
        <flux:input :label="__('Reorder level')" name="reorder_level" type="number" min="0" max="999999" :value="old('reorder_level', $product->reorder_level ?? 0)" required />
        <flux:button type="submit" variant="primary">{{ __('Save product') }}</flux:button>
    </form>
</x-layout>
