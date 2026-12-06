<x-layout :title="__('Dashboard')">
    <header class="page-head">
        <div><p class="eyebrow">{{ $month->translatedFormat('F Y') }}</p><h1>{{ __('Business overview') }}</h1></div>
        @can('create', App\Models\Invoice::class)
            <flux:button href="{{ route('invoices.create') }}" variant="primary" icon="plus">{{ __('New invoice') }}</flux:button>
        @endcan
    </header>
    @can('viewAny', App\Models\Invoice::class)
        @if ($currencies->count() > 1)
            <form method="get" action="{{ route('dashboard') }}" class="mb-4 flex items-end gap-3">
                <flux:select :label="__('Report currency')" name="currency">
                    @foreach ($currencies as $code)
                        <flux:select.option :value="$code" :selected="$currency === $code">{{ $code }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:button type="submit">{{ __('Apply') }}</flux:button>
            </form>
        @endif
        <section class="metrics" aria-label="{{ __('Business totals') }}">
            @foreach ([['Sales this month', $sales, 'document-text'], ['Received this month', $received, 'banknotes'], ['Outstanding balance', $outstanding, 'clock']] as [$label, $value, $icon])
                <article><div><span>{{ __($label) }}</span><flux:icon :name="$icon" class="size-5" /></div><strong>@money($value, $currency)</strong></article>
            @endforeach
        </section>
    @endcan
    @can('viewProfit', App\Models\Invoice::class)
        <x-sales-profit :title="__('Profit this month')" :profit="$profit" :currency="$currency" />
    @endcan
    @if (Gate::allows('viewAny', App\Models\Invoice::class) || Gate::allows('viewAny', App\Models\Product::class))
        <div class="dashboard-grid">
            @can('viewAny', App\Models\Invoice::class)
                <section class="panel">
                    <div class="panel-head"><h2>{{ __('Recent invoices') }}</h2><a href="{{ route('invoices.index') }}" class="text-link">{{ __('View all') }}</a></div>
                    <x-invoice-list :invoices="$invoices" />
                </section>
            @endcan
            @can('viewAny', App\Models\Product::class)
                <section class="panel">
                    <div class="panel-head"><h2>{{ __('Low stock') }}</h2><flux:icon.archive-box class="size-5 text-zinc-500" /></div>
                    @forelse ($lowStock as $product)
                        <a class="stock-row" href="{{ route('inventory.show', $product) }}"><span>{{ $product->name }}<small>{{ $product->sku }}</small></span><span class="pill attention">{{ __(':count left', ['count' => $product->stock]) }}</span></a>
                    @empty
                        <div class="empty"><flux:icon.check-circle /><p>{{ __('No products at their reorder level.') }}</p></div>
                    @endforelse
                    <div class="panel-foot"><a href="{{ route('inventory.index') }}" class="text-link">{{ __('Open inventory →') }}</a></div>
                </section>
            @endcan
        </div>
    @else
        <section class="panel">
            <div class="empty">
                <flux:icon.squares-2x2 />
                <p>{{ __('No workspace modules are assigned to your role yet. Contact an administrator.') }}</p>
            </div>
        </section>
    @endif
</x-layout>
