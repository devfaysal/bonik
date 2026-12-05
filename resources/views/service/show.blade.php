<x-layout :title="__('Warranty claim #:id', ['id' => $claim->id])">
    <header class="page-head"><div><a class="back" href="{{ route('service.index') }}">{{ __('← After-sales') }}</a><h1>{{ __('Claim #:id', ['id' => $claim->id]) }}</h1><p>{{ __($claim->status) }}</p></div>
        <flux:button href="{{ route('invoices.show',$claim->sale->line->invoice_id) }}">{{ __('View invoice') }}</flux:button></header>
    <section class="panel padded space-y-3"><h2>{{ $claim->sale->line->description }} · {{ $claim->sale->serial->number }}</h2>
        <p>{{ \App\Models\Customer::displayName($claim->sale->line->invoice->customer) }} · {{ $claim->sale->line->invoice->customer_phone }}</p>
        <p>{{ __('Customer warranty through :date', ['date' => $claim->sale->warranty_until ?? '—']) }}</p>
        <p>{{ __('Supplier') }} · {{ $claim->sale->serial->purchaseLine?->purchase->supplier->name ?? __('Unknown') }} · {{ __('Coverage through :date', ['date' => $claim->sale->serial->purchaseLine?->supplier_warranty_until ?? '—']) }}</p>
        <p>{{ $claim->issue }}</p>
    </section>
    <div class="dashboard-grid mt-5"><section class="panel padded"><h2>{{ __('Claim history') }}</h2>
        @foreach($updates as $update)<div class="stock-row"><span>{{ __($update->status) }} · {{ $update->note }}<small>{{ $update->created_at }} @if($update->customer_contacted) · {{ __('Customer contacted') }} @endif</small></span></div>@endforeach
        <p class="muted">{{ __('Opened :date', ['date' => $claim->created_at]) }}</p></section>
        @if(Gate::allows('update', $claim) && $claim->status !== 'Closed')<form class="panel padded space-y-3" action="{{ route('service.update',$claim) }}" method="post">@csrf<x-submission-token />
            <flux:select name="status" :label="__('Claim status')">@foreach(\App\Models\WarrantyClaim::STATUSES as $status)<flux:select.option :value="$status" :selected="old('status',$claim->status)===$status">{{ __($status) }}</flux:select.option>@endforeach</flux:select>
            <flux:textarea :label="__('Service note')" name="note" rows="3" maxlength="1000" required>{{ old('note') }}</flux:textarea>
            <flux:checkbox :label="__('Customer contacted')" name="customer_contacted" value="1" :checked="(bool)old('customer_contacted')" />
            <flux:button type="submit" variant="primary">{{ __('Save update') }}</flux:button>
        </form>@endif</div>
</x-layout>
