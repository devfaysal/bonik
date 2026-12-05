@inject('business', 'App\Models\BusinessSetting')
<x-layout :title="__('Sign in')" :guest="true">
    <main class="entry">
        <section class="entry-art">
            <x-brand />
            <div class="book-scene" aria-hidden="true">
                <div class="ledger back-book"></div>
                <div class="ledger front-book">
                    <div class="book-band"></div>
                    <strong>{{ __('Bonik') }}</strong>
                    <span class="book-caption">{{ __('Business ledger') }}</span>
                    <div class="book-lines"></div>
                </div>
            </div>
            <div class="entry-caption"><span class="short-rule"></span>{{ __('Sales, stock & payments') }}</div>
        </section>
        <section class="entry-form">
            <form class="space-y-6 w-full max-w-sm" method="post" action="{{ route('login.store') }}">@csrf
                <header><p class="eyebrow">{{ __('Business workspace') }}</p><h1>{{ __('Sign in to :business', ['business' => $business->name]) }}</h1></header>
                <flux:input :label="__('Email address')" name="email" type="email" autocomplete="username" :value="old('email')" required autofocus />
                <flux:input :label="__('Password')" name="password" type="password" autocomplete="current-password" required viewable />
                <flux:button type="submit" variant="primary" class="w-full" icon:trailing="arrow-right">{{ __('Sign in') }}</flux:button>
            </form>
        </section>
    </main>
</x-layout>
