@inject('business', 'App\Models\BusinessSetting')
<x-layout :title="__('Audit log')">
    <header class="page-head"><h1>{{ __('Audit log') }}</h1></header>
    <section class="panel">
        <form class="filter flex-wrap" method="get" action="{{ route('audit.index') }}">
            <flux:select :aria-label="__('Category')" name="log" class="max-w-48">
                <flux:select.option value="">{{ __('All categories') }}</flux:select.option>
                @foreach ($logs as $key => $label)
                    <flux:select.option :value="$key" :selected="$log === $key">{{ __($label) }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select :aria-label="__('Operator')" name="causer_id" class="max-w-56">
                <flux:select.option value="">{{ __('All staff') }}</flux:select.option>
                @foreach ($staff as $member)
                    <flux:select.option :value="$member->id" :selected="$causerId === $member->id">{{ $member->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input :aria-label="__('Search description')" name="q" :placeholder="__('Action or event')" :value="$search" icon="magnifying-glass" />
            <flux:button type="submit">{{ __('Filter') }}</flux:button>
            @if ($log !== '' || $causerId !== null || $search !== '')
                <a href="{{ route('audit.index') }}" class="text-link">{{ __('Clear') }}</a>
            @endif
        </form>
        @if ($activities->count())
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('Time') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Operator') }}</th>
                            <th>{{ __('Event') }}</th>
                            <th>{{ __('Details') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activities as $entry)
                            @php
                                $changes = $entry->attribute_changes?->toArray() ?? [];
                                $newValues = $changes['attributes'] ?? [];
                                $oldValues = $changes['old'] ?? [];
                                $extra = collect($entry->properties?->toArray() ?? [])->except(['ip', 'user_agent'])->all();
                                $ip = $entry->getProperty('ip');
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap">
                                    {{ $entry->created_at?->timezone($business->timezone)->translatedFormat('d M Y, H:i') }}
                                    @if ($ip)
                                        <small>{{ $ip }}</small>
                                    @endif
                                </td>
                                <td>{{ __($logs[$entry->log_name] ?? ucfirst((string) $entry->log_name)) }}</td>
                                <td>{{ $entry->causer?->name ?? __('System / Guest') }}</td>
                                <td>
                                    {{ __(ucfirst($entry->description)) }}
                                    @if ($entry->subject_type && $entry->subject_id)
                                        <small>{{ class_basename($entry->subject_type) }} #{{ $entry->subject_id }}</small>
                                    @endif
                                </td>
                                <td class="text-xs">
                                    @foreach ($newValues as $field => $value)
                                        <div>
                                            <span class="font-medium">{{ $field }}:</span>
                                            @if (array_key_exists($field, $oldValues))
                                                <span class="muted">{{ is_scalar($oldValues[$field]) || $oldValues[$field] === null ? ($oldValues[$field] ?? '—') : json_encode($oldValues[$field]) }} →</span>
                                            @endif
                                            {{ is_scalar($value) || $value === null ? ($value ?? '—') : json_encode($value) }}
                                        </div>
                                    @endforeach
                                    @foreach ($extra as $field => $value)
                                        <div>
                                            <span class="font-medium">{{ $field }}:</span>
                                            {{ is_scalar($value) || $value === null ? ($value ?? '—') : json_encode($value) }}
                                        </div>
                                    @endforeach
                                    @if ($newValues === [] && $extra === [])
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $activities->links() }}
        @else
            <div class="empty">
                <flux:icon.shield-check />
                <p>{{ __('No matching audit log entries.') }}</p>
            </div>
        @endif
    </section>
</x-layout>
