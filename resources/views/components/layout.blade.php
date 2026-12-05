@props(['title', 'guest' => false])
@inject('business', 'App\Models\BusinessSetting')
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173f34">
    <title>{{ $title }} · {{ $business->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts
    @livewireStyles
    @stack('head')
</head>
<body>
@if ($guest)
    {{ $slot }}
@else
    <div class="workspace">
        <aside class="rail no-print">
            <a href="{{ route('dashboard') }}" aria-label="{{ __(':business dashboard', ['business' => $business->name]) }}"><x-brand /></a>
            <nav aria-label="{{ __('Main navigation') }}">
                @foreach ([
                    ['dashboard', 'dashboard', 'squares-2x2', 'Overview', null],
                    ['invoices.*', 'invoices.index', 'document-text', 'Sales invoices', null],
                    ['customers.*', 'customers.index', 'users', 'Customers', null],
                    ['inventory.*', 'inventory.index', 'archive-box', 'Inventory', null],
                    ['purchases.*','purchases.index','shopping-bag','Purchases', ['viewAny', App\Models\Purchase::class]],
                    ['quotes.*','quotes.index','clipboard-document-list','Quotations', null],
                    ['service.*','service.index','wrench-screwdriver','After-sales', null],
                    ['payments.*', 'payments.index', 'banknotes', 'Payments', null],
                    ['settings.*', 'settings.business', 'cog-6-tooth', 'Business settings', ['manage', App\Models\BusinessSetting::class]],
                    ['staff.*', 'staff.index', 'user-group', 'Staff', ['viewAny', App\Models\User::class]],
                    ['account.*', 'account.password', 'lock-closed', 'Change password', null],
                ] as [$pattern, $route, $icon, $label, $ability])
                    @continue(isset($ability) && Gate::denies($ability[0], $ability[1]))
                    <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
                        <flux:icon :name="$icon" variant="outline" class="size-5" />{{ __($label) }}
                    </a>
                @endforeach
            </nav>
            <div class="operator">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="truncate">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf
                    <flux:button type="submit" size="sm" variant="ghost" icon="arrow-right-start-on-rectangle" :aria-label="__('Sign out')" :title="__('Sign out')" />
                </form>
            </div>
        </aside>
        <main class="canvas">
            <div class="workspace-bar no-print"><span><flux:icon.building-storefront class="size-4" />{{ __(':business workspace', ['business' => $business->name]) }}</span><time>{{ now($business->timezone)->locale(app()->getLocale())->translatedFormat('D, d M Y') }}</time></div>
            @if (session('status'))<div role="status" class="notice no-print">{{ session('status') }}</div>@endif
            {{ $slot }}
        </main>
    </div>
@endif
@livewireScripts
@fluxScripts
</body>
</html>
