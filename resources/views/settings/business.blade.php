<x-layout :title="__('Business settings')">
    <header class="page-head"><h1>{{ __('Business settings') }}</h1></header>
    <form method="post" action="{{ route('settings.business.update') }}" enctype="multipart/form-data" class="panel form-panel space-y-6">
        @csrf
        @method('put')
        <flux:input :label="__('Business name')" name="name" :value="old('name', $business->name)" required maxlength="255" />
        <flux:textarea :label="__('Business address')" name="address" rows="3" maxlength="2000">{{ old('address', $business->address) }}</flux:textarea>
        <div class="form-pair">
            <flux:input :label="__('Business email')" name="email" type="email" :value="old('email', $business->email)" maxlength="255" />
            <flux:input :label="__('Business phone')" name="phone" type="tel" :value="old('phone', $business->phone)" maxlength="50" />
        </div>
        <flux:input :label="__('Currency code')" name="currency" maxlength="3" minlength="3" placeholder="BDT" :value="old('currency', $business->currency)" :description="__('Use a three-letter code. Changing currency keeps the numeric prices and costs in your catalog. Review them before issuing another invoice.')" required />
        <flux:select :label="__('Workspace language')" name="locale">
            @foreach ($business::LANGUAGES as $code => $language)
                <flux:select.option :value="$code" :selected="old('locale', $business->locale) === $code" :lang="$code">{{ $language }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select :label="__('Business time zone')" name="timezone">
            @foreach ($timezones as $timezone)
                <flux:select.option :value="$timezone" :selected="old('timezone', $business->timezone) === $timezone">{{ $timezone }}</flux:select.option>
            @endforeach
        </flux:select>
        @if ($business->logo_id)
            <img class="h-16 max-w-full object-contain" src="{{ route('business.logo', $business->logo_id) }}" alt="{{ __('Current business logo') }}">
        @endif
        <flux:input :label="__('Business logo')" type="file" name="logo" accept="image/png,image/jpeg,image/webp" :description="__('PNG, JPEG or WebP, up to 1 MB and 2048 × 2048 pixels.')" />
        @if ($business->logo_id)
            <flux:checkbox :label="__('Remove current logo')" name="remove_logo" value="1" :checked="(bool) old('remove_logo')" />
        @endif
        <flux:button type="submit" variant="primary">{{ __('Save business settings') }}</flux:button>
    </form>
</x-layout>
