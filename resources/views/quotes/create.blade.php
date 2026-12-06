@inject('business','App\Models\BusinessSetting')
<x-layout :title="__('New quotation')">
    <header class="page-head"><div><a class="back" href="{{ route('quotes.index') }}">{{ __('← Quotations') }}</a><h1>{{ __('New quotation') }}</h1></div></header>
    <form class="panel padded space-y-5" method="post" action="{{ route('quotes.store') }}">@csrf<x-submission-token /><x-form-errors />
        <flux:input type="hidden" name="currency" class="hidden!" :value="$business->currency" />
        <div class="space-y-3" x-data="{ selected: @js($customers === null ? '' : (string) old('customer_id', $selectedCustomerId)) }">
            @if ($customers !== null)
                <x-customer-select :customers="$customers" name="customer_id" x-model="selected" />
            @endif
            <fieldset x-show="!selected" x-bind:disabled="!!selected" x-cloak class="space-y-3">
                <div class="form-pair"><flux:input :label="__('Customer')" name="customer" :value="old('customer')" maxlength="255" required /><flux:input :label="__('Customer phone')" type="tel" name="customer_phone" :value="old('customer_phone')" maxlength="40" /></div>
                @can('create', App\Models\Customer::class)
                    <flux:checkbox name="save_customer" value="1" :checked="(bool) old('save_customer')" :label="__('Save customer for future sales')" />
                @endcan
            </fieldset>
        </div>
        <div class="form-pair"><flux:input :label="__('Installation site')" name="site" :value="old('site')" maxlength="255" /><flux:input :label="__('Valid through')" type="date" name="valid_until" :value="old('valid_until',now($business->timezone)->addDays(30)->toDateString())" required /></div>
        <h2>{{ $kit?->name ?? __('Quoted items') }} · {{ $business->currency }}</h2>
        <x-document-lines :products="$products" :initial="$kit?->lines ?? [['quantity'=>1]]" />
        <div><flux:button type="submit" variant="primary">{{ __('Save quotation') }}</flux:button></div>
        <details @if($errors->has('kit_name')) open @endif class="border-t border-zinc-200 pt-3"><summary>{{ __('Save these items as a reusable kit') }}</summary>
            <div class="mt-3 space-y-3"><flux:input :label="__('Kit name')" name="kit_name" :value="old('kit_name')" maxlength="255" />
            <flux:button type="submit" name="action" value="kit" formnovalidate>{{ __('Save kit') }}</flux:button></div>
        </details>
    </form>
</x-layout>
