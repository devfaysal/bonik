@props(['title', 'profit', 'currency'])
<section class="panel padded no-print my-5">
    <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
        <h2>{{ $title }}</h2>
        <dl class="flex flex-wrap gap-x-8 gap-y-3">
            <div>
                <dt class="muted text-sm">{{ __('Cost of goods sold') }}</dt>
                <dd class="font-semibold tabular-nums">@if ($profit->costMinor === null) {{ __('Unknown') }} @else @money($profit->costMinor, $currency) @endif</dd>
            </div>
            <div>
                <dt class="muted text-sm">{{ __('Gross profit') }}</dt>
                <dd class="font-semibold tabular-nums">@if ($profit->grossProfitMinor === null) {{ __('Unknown') }} @else @money($profit->grossProfitMinor, $currency) @endif</dd>
            </div>
        </dl>
    </div>
    @if ($profit->missingCostLines)
        <p class="muted mt-3 text-sm">{{ __($profit->missingCostLines === 1 ? 'Figures exclude :count invoice line with no recorded cost.' : 'Figures exclude :count invoice lines with no recorded cost.', ['count' => $profit->missingCostLines]) }}</p>
    @endif
</section>
