@props(['document', 'saveRoute'])
<div class="no-print mt-2">
    @if ($document->customer_id)
        <a class="text-link" href="{{ route('customers.show', $document->customer_id) }}">{{ __('Customer profile') }}</a>
    @elseif (filled($document->customer) && strcasecmp($document->customer, \App\Models\Customer::WALK_IN) !== 0)
        <form method="post" action="{{ route($saveRoute, $document) }}">@csrf
            <flux:button type="submit" size="sm" icon="user-plus">{{ __('Save customer') }}</flux:button>
        </form>
    @endif
</div>
