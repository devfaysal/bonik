<x-layout :title="__('Customers')">
    <header class="page-head"><h1>{{ __('Customers') }}</h1>@can('create', App\Models\Customer::class)<flux:button href="{{ route('customers.create') }}" variant="primary" icon="plus">{{ __('Add customer') }}</flux:button>@endcan</header>
    <section class="panel">
        <form class="filter" method="get" action="{{ route('customers.index') }}">
            <flux:input name="q" :aria-label="__('Search customers')" :placeholder="__('Name or phone number')" :value="$search" maxlength="100" icon="magnifying-glass" />
            <flux:button type="submit">{{ __('Search') }}</flux:button>
            @if ($search !== '')<a class="text-link" href="{{ route('customers.index') }}">{{ __('Clear') }}</a>@endif
        </form>
        @if ($customers->count())
            <div class="table-wrap"><table><thead><tr><th>{{ __('Customer') }}</th><th>{{ __('Phone') }}</th></tr></thead><tbody>
                @foreach ($customers as $contact)
                    <tr><td><a class="text-link" href="{{ route('customers.show', $contact) }}">{{ $contact->name }}</a><small>#{{ $contact->id }}</small></td><td>{{ $contact->phone ?? '—' }}</td></tr>
                @endforeach
            </tbody></table></div>
        @else
            <p class="empty">{{ $search === '' ? __('Customers saved here or on a sales document will appear here.') : __('No matching customers.') }}</p>
        @endif
        {{ $customers->links() }}
    </section>
</x-layout>
