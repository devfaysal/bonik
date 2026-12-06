<x-layout :title="__('Staff')">
    <header class="page-head">
        <h1>{{ __('Staff') }}</h1>
        <div class="flex flex-wrap gap-2">
            @can('viewAny', Spatie\Permission\Models\Role::class)
                <flux:button :href="route('roles.index')" icon="key">{{ __('Manage roles') }}</flux:button>
            @endcan
            <flux:button :href="route('staff.create')" variant="primary" icon="plus">{{ __('Add staff account') }}</flux:button>
        </div>
    </header>
    <section class="panel">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Name') }}</flux:table.column>
                <flux:table.column>{{ __('Email address') }}</flux:table.column>
                <flux:table.column>{{ __('Role') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column>{{ __('Action') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($staff as $account)
                    <flux:table.row>
                        <flux:table.cell>{{ $account->name }}</flux:table.cell>
                        <flux:table.cell>{{ $account->email }}</flux:table.cell>
                        <flux:table.cell>{{ \App\Models\User::roleLabel($account->roleName()) }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$account->is_active ? 'green' : 'zinc'">{{ $account->is_active ? __('Active') : __('Disabled') }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if (auth()->user()->is($account))
                                <flux:button :href="route('account.password')" size="sm">{{ __('Change password') }}</flux:button>
                            @else
                                <flux:button :href="route('staff.edit', $account)" size="sm">{{ __('Edit') }}</flux:button>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        {{ $staff->links() }}
    </section>
</x-layout>
