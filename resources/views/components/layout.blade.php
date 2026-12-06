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
    <div class="workspace" x-data="{ navOpen: false }" :class="{ 'nav-open': navOpen }" @keydown.escape.window="navOpen = false">
        <div class="drawer-backdrop no-print" @click="navOpen = false" aria-hidden="true"></div>
        <aside class="rail no-print" :aria-hidden="window.innerWidth <= 820 && ! navOpen ? 'true' : null">
            <div class="rail-head">
                <a href="{{ route('dashboard') }}" aria-label="{{ __(':business dashboard', ['business' => $business->name]) }}"><x-brand :show-name="false" /></a>
                <button type="button" class="rail-close" @click="navOpen = false" aria-label="{{ __('Close navigation') }}">
                    <flux:icon.x-mark class="size-5" />
                </button>
            </div>
            <nav aria-label="{{ __('Main navigation') }}">
                @foreach ([
                    ['dashboard', 'dashboard', 'squares-2x2', 'Dashboard', null],
                    ['invoices.*', 'invoices.index', 'document-text', 'Sales invoices', ['viewAny', App\Models\Invoice::class]],
                    ['customers.*', 'customers.index', 'users', 'Customers', ['viewAny', App\Models\Customer::class]],
                    ['inventory.*', 'inventory.index', 'archive-box', 'Inventory', ['viewAny', App\Models\Product::class]],
                    ['purchases.*','purchases.index','shopping-bag','Purchases', ['viewAny', App\Models\Purchase::class]],
                    ['quotes.*','quotes.index','clipboard-document-list','Quotations', ['viewAny', App\Models\Quotation::class]],
                    ['service.*','service.index','wrench-screwdriver','After-sales', ['viewAny', App\Models\WarrantyClaim::class]],
                    ['payments.*', 'payments.index', 'banknotes', 'Payments', ['viewAny', App\Models\Payment::class]],
                    ['settings.*', 'settings.business', 'cog-6-tooth', 'Business settings', ['manage', App\Models\BusinessSetting::class]],
                    ['staff.*', 'staff.index', 'user-group', 'Staff', ['viewAny', App\Models\User::class]],
                    ['roles.*', 'roles.index', 'key', 'Roles', ['viewAny', Spatie\Permission\Models\Role::class]],
                    ['audit.*', 'audit.index', 'shield-check', 'Audit log', ['viewAny', Spatie\Activitylog\Models\Activity::class]],
                ] as [$pattern, $route, $icon, $label, $ability])
                    @continue(isset($ability) && Gate::denies($ability[0], $ability[1]))
                    <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif @click="navOpen = false">
                        <flux:icon :name="$icon" variant="outline" class="size-5" />{{ __($label) }}
                    </a>
                @endforeach
            </nav>
        </aside>
        <div class="main-shell">
            <header class="workspace-bar no-print">
                <div class="workspace-bar-left">
                    <button type="button" class="nav-toggle" @click="navOpen = true" aria-label="{{ __('Open navigation') }}">
                        <flux:icon.bars-3 class="size-5" />
                    </button>
                    <span class="workspace-name">
                        <flux:icon.building-storefront class="size-4" />
                        <span class="truncate">{{ __(':business workspace', ['business' => $business->name]) }}</span>
                    </span>
                </div>
                <div class="workspace-bar-right">
                    <time class="workspace-date">{{ now($business->timezone)->locale(app()->getLocale())->translatedFormat('D, d M Y') }}</time>
                    <flux:dropdown position="bottom" align="end">
                        <button type="button" class="operator-pill" aria-label="{{ __('Account menu') }}">
                            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="operator-name truncate">{{ auth()->user()->name }}</span>
                            <flux:icon.chevron-down class="size-4 text-zinc-500 shrink-0" />
                        </button>
                        <flux:menu>
                            <div class="px-2.5 py-1.5 text-xs">
                                <div class="font-semibold text-zinc-900 truncate">{{ auth()->user()->name }}</div>
                                <div class="text-zinc-500">{{ \App\Models\User::roleLabel(auth()->user()->roleName()) }}</div>
                            </div>
                            <flux:menu.separator />
                            <flux:menu.item :href="route('account.password')" icon="lock-closed">{{ __('Change password') }}</flux:menu.item>
                            <flux:menu.separator />
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <flux:menu.item type="submit" icon="arrow-right-start-on-rectangle" variant="danger">{{ __('Sign out') }}</flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </header>
            <main class="canvas">
                @if (session('status'))<div role="status" class="notice no-print">{{ session('status') }}</div>@endif
                {{ $slot }}
            </main>
        </div>
    </div>
@endif
@livewireScripts
@fluxScripts
</body>
</html>
