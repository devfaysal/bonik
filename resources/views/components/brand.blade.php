@inject('business', 'App\Models\BusinessSetting')
<span class="brand max-w-full">
    @if ($business->logo_id)
        <img src="{{ route('business.logo', $business->logo_id) }}" alt="" class="size-9 shrink-0 object-contain">
    @else
        <span class="brand-mark shrink-0" aria-hidden="true"><i></i><i></i><i></i></span>
    @endif
    <span class="truncate" title="{{ $business->name }}">{{ $business->name }}</span>
</span>
