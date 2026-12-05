<x-layout :title="__('Inventory')">
    <header class="page-head"><h1>{{ __('Inventory') }}</h1>@can('create', App\Models\Product::class)<flux:button href="{{ route('inventory.create') }}" variant="primary" icon="plus">{{ __('Add product') }}</flux:button>@endcan</header>
    <section class="panel">
        <form class="filter" method="get" action="{{ route('inventory.index') }}"><flux:input :aria-label="__('Search products')" name="q" :placeholder="__('Name, SKU, barcode or serial')" :value="$query" icon="magnifying-glass" /><flux:button type="submit">{{ __('Search') }}</flux:button>
            @if ($query !== '')<a href="{{ route('inventory.index') }}" class="text-link">{{ __('Clear') }}</a>@endif
        </form>
        @if ($products->count())
            <div class="table-wrap"><table>
                <thead><tr><th>{{ __('Product') }}</th><th>{{ __('SKU') }}</th><th class="numeric">{{ __('Selling price') }}</th>@can('create', App\Models\Product::class)<th class="numeric">{{ __('Unit cost') }}</th>@endcan<th class="numeric">{{ __('On hand') }}</th></tr></thead>
                <tbody>@foreach ($products as $product)
                    <tr>
                        <td><a href="{{ route('inventory.show', ['product' => $product, 'serial' => $product->matches_serial ? $query : null]) }}" class="text-link">{{ $product->name }}</a></td>
                        <td>{{ $product->sku }}</td>
                        <td class="numeric">@money($product->price_minor)</td>
                        @can('create', App\Models\Product::class)
                        <td class="numeric">@if ($product->displayedUnitCost() === null)<a class="text-link" href="{{ route('inventory.edit', $product) }}">{{ __('Set unit cost') }}</a>@else @money($product->displayedUnitCost()) @endif</td>
                        @endcan
                        <td class="numeric">@if($product->is_service) {{ __('Service') }} @else <span @class(['pill', 'attention' => $product->stock <= $product->reorder_level])>{{ $product->stock }}</span> @endif</td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @else
            <div class="empty"><flux:icon.archive-box /><p>{{ $query === '' ? __('Add your first product to start tracking stock.') : __('No matching products.') }}</p></div>
        @endif
        {{ $products->links() }}
    </section>
</x-layout>
