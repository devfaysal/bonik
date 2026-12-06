@props(['document', 'saveRoute'])
<div class="no-print mt-2">
    @if ($document->customer_id)
        @can('viewAny', App\Models\Customer::class)
            <a class="text-link" href="{{ route('customers.show', $document->customer_id) }}">{{ __('Customer profile') }}</a>
        @endcan
    @elseif (filled($document->customer) && strcasecmp($document->customer, \App\Models\Customer::WALK_IN) !== 0)
        @can('create', App\Models\Customer::class)
            <form method="post" action="{{ route($saveRoute, $document) }}">@csrf
                <flux:button type="submit" size="sm" icon="user-plus">{{ __('Save customer') }}</flux:button>
            </form>
        @endcan
    @endif
</div>
