@php
    $title = $config['title'] !== '' ? $config['title'] : $fallbackTitle;
    $intro = $config['intro'] !== '' ? $config['intro'] : $fallbackIntro;

    // Shared by the session middleware; a render outside a web request has no bag.
    $errorsBag = $errors ?? new \Illuminate\Support\ViewErrorBag;

    // The POST route is behind `guest`: a signed-in visitor who lands here is sent
    // onward rather than shown a form that cannot succeed.
    $signedIn = ! $preview && auth()->check();

    $inputClass = 'w-full rounded-lg border border-vp-divider bg-vp-bg px-3 py-2 text-vp-text-1 outline-none focus:border-vp-brand-1';
    $labelClass = 'mb-1 block text-sm font-medium text-vp-text-1';
    $buttonClass = 'inline-flex h-10 w-full items-center justify-center rounded-full bg-vp-brand-3 px-5 text-sm font-medium text-white transition-colors hover:bg-vp-brand-2';
@endphp

<section class="mx-auto w-full max-w-md">
    {{-- Padding on an inner wrapper: the canvas pins the class list of the replaced
         root node, so a root utility added later never reaches a saved page. --}}
    <div class="py-20">
    <div class="rounded-2xl border border-vp-divider bg-vp-bg-elv p-6 sm:p-8">
        @if ($preview)
            <span
                class="sr-only"
                data-vb-field="redirect"
                data-vb-field-type="text"
                data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_redirect') }}"
            >{{ $config['redirect'] }}</span>
            <span
                class="sr-only"
                data-vb-field="show_login"
                data-vb-field-type="status"
                data-vb-status="{{ $config['show_login'] ? 'yes' : 'no' }}"
                data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_show_login') }}"
            >{{ $config['show_login'] ? 'yes' : 'no' }}</span>
        @endif

        <h2
            class="text-2xl font-bold text-vp-text-1"
            @if ($preview) data-vb-field="title" data-vb-field-type="text" data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_title') }}" @endif
        >{{ $title }}</h2>

        @if ($preview || $intro !== '')
            <p
                class="mt-2 text-sm text-vp-text-2"
                @if ($preview) data-vb-field="intro" data-vb-field-type="textarea" data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_intro') }}" @endif
            >{{ $intro }}</p>
        @endif

        @if ($signedIn)
            <div class="mt-6 rounded-lg bg-vp-bg-alt px-4 py-3 text-sm text-vp-text-2">
                {{ __('voodbuilder::blocks.auth.signed_in_as') }}
                <span class="font-semibold text-vp-text-1">{{ data_get(auth()->user(), 'name') }}</span>
            </div>

            <a
                href="{{ $urls['account'] }}"
                data-voodbuilder-skip-cta="true"
                class="{{ $buttonClass }} mt-4"
            >{{ __('voodbuilder::blocks.auth.go_account') }}</a>
        @else
            <form
                @if ($preview)
                    action="#" onsubmit="return false;"
                @else
                    method="POST" action="{{ $action }}"
                @endif
                class="mt-6 space-y-4"
            >
                @unless ($preview)
                    @csrf
                    @if ($returnTo !== '')
                        <input type="hidden" name="redirect" value="{{ $returnTo }}">
                    @endif
                @endunless

                <div>
                    <label class="{{ $labelClass }}" for="voodbuilder-auth-register-name">{{ __('voodbuilder::auth.name') }}</label>
                    <input
                        id="voodbuilder-auth-register-name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        @if ($preview) disabled @endif
                        class="{{ $inputClass }}"
                        autocomplete="name"
                        required
                    >
                    @if ($errorsBag->has('name'))
                        <p class="mt-1 text-sm text-red-600">{{ $errorsBag->first('name') }}</p>
                    @endif
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="voodbuilder-auth-register-email">{{ __('voodbuilder::auth.email') }}</label>
                    <input
                        id="voodbuilder-auth-register-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        @if ($preview) disabled @endif
                        class="{{ $inputClass }}"
                        placeholder="{{ __('voodbuilder::blocks.auth.preview_email') }}"
                        autocomplete="email"
                        required
                    >
                    @if ($errorsBag->has('email'))
                        <p class="mt-1 text-sm text-red-600">{{ $errorsBag->first('email') }}</p>
                    @endif
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="voodbuilder-auth-register-password">{{ __('voodbuilder::auth.password') }}</label>
                    <input
                        id="voodbuilder-auth-register-password"
                        type="password"
                        name="password"
                        @if ($preview) disabled @endif
                        class="{{ $inputClass }}"
                        autocomplete="new-password"
                        required
                    >
                    @if ($errorsBag->has('password'))
                        <p class="mt-1 text-sm text-red-600">{{ $errorsBag->first('password') }}</p>
                    @endif
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="voodbuilder-auth-register-password-confirmation">{{ __('voodbuilder::auth.confirm_password') }}</label>
                    <input
                        id="voodbuilder-auth-register-password-confirmation"
                        type="password"
                        name="password_confirmation"
                        @if ($preview) disabled @endif
                        class="{{ $inputClass }}"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button
                    type="{{ $preview ? 'button' : 'submit' }}"
                    @if ($preview) data-voodbuilder-skip-cta="true" @endif
                    class="{{ $buttonClass }}"
                >{{ __('voodbuilder::auth.register') }}</button>
            </form>
        @endif

        @if ($config['show_login'])
            <p class="mt-6 text-center text-sm text-vp-text-2">
                {{ __('voodbuilder::auth.already_have_account') }}
                <a
                    href="{{ $preview ? '#' : $urls['login'] }}"
                    data-voodbuilder-skip-cta="true"
                    class="font-medium text-vp-brand-1 hover:text-vp-brand-2"
                >{{ __('voodbuilder::auth.login') }}</a>
            </p>
        @endif
    </div>
    </div>
</section>
