@extends(config('voodbuilder.layouts.page', 'voodbuilder::layouts.page'))

@php
    // SSO-only installation: there is no password to ask for, so the packaged
    // screen renders the provider button alone (the controller already redirects
    // guests here, this keeps the page correct when it is reached directly).
    $ssoOnly = \Voodflow\Voodbuilder\Support\ExternalAuth::onlyExternal();
    $ssoUrl = $ssoOnly ? \Voodflow\Voodbuilder\Support\ExternalAuth::loginUrl() : null;
@endphp

@section('page')
    <div class="mx-auto max-w-md py-20">
        <h1 class="mb-6 text-3xl font-bold text-vp-text-1">{{ __('voodbuilder::auth.login_title') }}</h1>

        @if ($ssoOnly)
            <a
                href="{{ $ssoUrl }}"
                rel="nofollow"
                class="inline-flex h-10 w-full items-center justify-center rounded-full bg-vp-brand-3 px-5 text-sm font-medium text-white transition-colors hover:bg-vp-brand-2"
            >{{ __('voodbuilder::auth.login') }}</a>
        @else
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="mb-1 block text-sm font-medium text-vp-text-1" for="login-email">{{ __('voodbuilder::auth.email') }}</label>
                    <input
                        id="login-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="w-full rounded-lg border border-vp-divider bg-vp-bg px-3 py-2 text-vp-text-1 outline-none focus:border-vp-brand-1"
                        autocomplete="email"
                        required
                        autofocus
                    >
                    @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-vp-text-1" for="login-password">{{ __('voodbuilder::auth.password') }}</label>
                    <input
                        id="login-password"
                        type="password"
                        name="password"
                        class="w-full rounded-lg border border-vp-divider bg-vp-bg px-3 py-2 text-vp-text-1 outline-none focus:border-vp-brand-1"
                        autocomplete="current-password"
                        required
                    >
                    @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-vp-text-2">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('voodbuilder::auth.remember') }}</span>
                </label>

                <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-full bg-vp-brand-3 px-5 text-sm font-medium text-white transition-colors hover:bg-vp-brand-2">
                    {{ __('voodbuilder::auth.login') }}
                </button>
            </form>
        @endif

        @if (! $ssoOnly && config('voodbuilder.auth.registration_enabled', true) && Route::has('register'))
            <p class="mt-6 text-center text-sm text-vp-text-2">
                {{ __('voodbuilder::auth.no_account') }}
                <a href="{{ route('register') }}" class="font-medium text-vp-brand-1 hover:text-vp-brand-2">{{ __('voodbuilder::auth.create_account') }}</a>
            </p>
        @endif
    </div>
@endsection
