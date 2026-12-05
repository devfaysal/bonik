@props(['customers'])
<flux:select variant="listbox" searchable clearable :label="__('Saved customer')" :placeholder="__('Search by name or phone')" {{ $attributes }}>
    @foreach ($customers as $contact)
        <flux:select.option :value="(string) $contact->id">{{ $contact->name }} · {{ $contact->phone ?? __('Customer #:id', ['id' => $contact->id]) }}</flux:select.option>
    @endforeach
</flux:select>
