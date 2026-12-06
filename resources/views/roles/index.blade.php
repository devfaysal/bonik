<x-layout :title="__('Roles & permissions')">
    <header class="page-head">
        <h1>{{ __('Roles & permissions') }}</h1>
        <flux:button :href="route('roles.create')" variant="primary" icon="plus">{{ __('Add role') }}</flux:button>
    </header>
    <flux:error name="role" class="mb-4" />
    <section class="panel">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Role') }}</flux:table.column>
                <flux:table.column>{{ __('Permissions') }}</flux:table.column>
                <flux:table.column>{{ __('Staff') }}</flux:table.column>
                <flux:table.column>{{ __('Action') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($roles as $role)
                    <flux:table.row>
                        <flux:table.cell>
                            <div class="font-medium">{{ \App\Models\User::roleLabel($role->name) }}</div>
                            <small class="muted">{{ $role->name }}</small>
                        </flux:table.cell>
                        <flux:table.cell>
                            @if ($role->permissions->isEmpty())
                                <span class="muted">{{ __('None (basic staff access)') }}</span>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($role->permissions as $permission)
                                        <flux:badge size="sm" color="zinc">{{ __(\App\Support\AccessControl::PERMISSIONS[$permission->name] ?? $permission->name) }}</flux:badge>
                                    @endforeach
                                </div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $role->users_count }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2">
                                @can('update', $role)
                                    <flux:button :href="route('roles.edit', $role)" size="sm">{{ __('Edit') }}</flux:button>
                                @else
                                    <span class="muted text-xs">{{ __('Protected') }}</span>
                                @endcan
                                @can('delete', $role)
                                    @if ($role->users_count === 0)
                                        <form method="post" action="{{ route('roles.destroy', $role) }}">
                                            @csrf
                                            @method('delete')
                                            <flux:button type="submit" size="sm" variant="danger">{{ __('Delete') }}</flux:button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </section>
</x-layout>
