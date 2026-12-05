@inject('business', 'App\Models\BusinessSetting')
@push('head')
    <style media="print">
        @page { size: {{ $format === 'roll' ? '76.2mm 50.8mm' : 'A4 portrait' }}; margin: {{ $format === 'roll' ? '0' : '10mm' }}; }
    </style>
@endpush
<x-layout :title="__('Price tags')">
    <header class="page-head no-print">
        <div>
            <a class="back" href="{{ route('inventory.show', $product) }}">← {{ $product->name }}</a>
            <h1>{{ __('Price tags') }}</h1>
        </div>
    </header>
    <form class="panel padded no-print mb-5" method="get" action="{{ route('inventory.price-tags', $product) }}"
        x-data="{ changed: false }" x-on:input="changed = true">
        <div class="flex flex-wrap items-end gap-4">
            <flux:input :label="__('Copies')" type="number" min="1" max="200" step="1" name="copies" :value="old('copies', $copies)" class="max-w-24" required />
            <flux:select :label="__('Paper')" name="format">
                <flux:select.option value="a4" :selected="$format === 'a4'">{{ __('A4 cut sheet · 14 tags per page') }}</flux:select.option>
                <flux:select.option value="roll" :selected="$format === 'roll'">{{ __('Thermal roll · 3 × 2 in') }}</flux:select.option>
            </flux:select>
            <flux:button type="submit">{{ __('Update preview') }}</flux:button>
            <flux:button variant="primary" icon="printer" x-bind:disabled="changed" onclick="window.print()">{{ __($copies == 1 ? 'Print :count tag' : 'Print :count tags', ['count' => $copies]) }}</flux:button>
        </div>
        <p class="mt-3 text-sm muted">{{ __('Print at 100% scale with browser headers and footers off.') }}</p>
    </form>
    <div class="tag-preview" aria-label="{{ __('Price tag preview') }}">
        @foreach (array_chunk(range(1, $copies), $format === 'roll' ? 1 : 14) as $sheet)
            <div @class(['tag-sheet', 'tag-roll' => $format === 'roll'])>
                @foreach ($sheet as $copy)
                    <article class="price-tag">
                        <small>{{ $business->name }}</small>
                        <h2>{{ $product->name }}</h2>
                        <strong>@money($product->price_minor)</strong>
                        <img src="{{ $barcodeImage }}" alt="{{ __('Code 128 barcode for :product', ['product' => $product->name]) }}">
                        <span>{{ $product->labelBarcode() }}</span>
                    </article>
                @endforeach
            </div>
        @endforeach
    </div>
</x-layout>
