@inject('business','App\Models\BusinessSetting')
<x-layout :title="__('Receive purchase')">
    <header class="page-head"><div><a class="back" href="{{ route('purchases.index') }}">{{ __('← Purchases') }}</a><h1>{{ __('Receive purchase') }}</h1></div></header>
    <form method="post" action="{{ route('purchases.store') }}" class="panel padded space-y-5">@csrf
        <x-form-errors /><x-submission-token />
        <flux:input type="hidden" class="hidden!" name="currency" :value="$business->currency" />
        <div class="form-pair"><flux:input :label="__('Supplier name')" name="supplier" list="known-suppliers" :value="old('supplier')" maxlength="255" required />
            <datalist id="known-suppliers">@foreach($suppliers as $name)<option value="{{ $name }}">@endforeach</datalist>
            <flux:input :label="__('Supplier delivery reference')" name="reference" :value="old('reference')" maxlength="100" required /></div>
        <h2>{{ __('Received items') }} · {{ $business->currency }}</h2>
        <x-document-lines :products="$products" purchase />
        <div><flux:button type="submit" variant="primary">{{ __('Post receipt') }}</flux:button></div>
    </form>
</x-layout>
