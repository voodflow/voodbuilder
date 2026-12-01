@php
    $title = $config['title'] !== '' ? $config['title'] : $fallbackTitle;
    $intro = $config['intro'] !== '' ? $config['intro'] : $fallbackIntro;

    // `$errors` is shared by the session middleware; a render outside a web request
    // (command, queue, export) must not blow up on a missing bag.
    $errorsBag = $errors ?? new \Illuminate\Support\ViewErrorBag;

    // Someone already has a session: the POST route is behind `guest`, so a form
    // here would only bounce. Show the way onward instead of a dead control.
    $signedIn = ! $preview && auth()->check();

    // The button belongs to the companion package that owns the provider: without
    // its view there is nothing to render, and the block stays a plain form.
    $ssoAvailable = view()->exists('filament-sso::frontend-login-button');
    $showSso = $config['show_sso'] && $ssoAvailable;

    // SSO-only: the installation (or this block) accepts nothing but the
    // provider, so the password form is not rendered at all. A missing provider
    // URL drops the whole idea — the page would otherwise have no way in.
    $ssoOnly = $config['sso_only'] && $showSso
        && \Voodflow\Voodbuilder\Support\ExternalAuth::loginUrl() !== null;

    $inputClass = 'w-full rounded-lg border border-vp-divider bg-vp-bg px-3 py-2 text-vp-text-1 outline-none focus:border-vp-brand-1';
    $labelClass = 'mb-1 block text-sm font-medium text-vp-text-1';
    $buttonClass = 'inline-flex h-10 w-full items-center justify-center rounded-full bg-vp-brand-3 px-5 text-sm font-medium text-white transition-colors hover:bg-vp-brand-2';
@endphp

<section class="mx-auto w-full max-w-md">
    {{-- Padding lives on this wrapper, not on the section: the canvas pins the
         class list of the replaced root node, so a root utility added to the block
         later never reaches a page that was already saved. --}}
    <div class="py-20">
    <div class="rounded-2xl border border-vp-divider bg-vp-bg-elv p-6 sm:p-8">
        @if ($preview)
            {{-- Editor-only markers: a dynamic block reads its settings from here, and
                 a `sr-only` element lets a toggle exist without showing in the layout. --}}
            <span
                class="sr-only"
                data-vb-field="redirect"
                data-vb-field-type="text"
                data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_redirect') }}"
            >{{ $config['redirect'] }}</span>
            @if ($ssoAvailable)
                {{-- The marker is the only handle on this setting: it stays in the
                     canvas even when the value is "no", otherwise hiding the button
                     would also hide the switch that brings it back. --}}
                <span
                    class="sr-only"
                    data-vb-field="show_sso"
                    data-vb-field-type="status"
                    data-vb-status="{{ $config['show_sso'] ? 'yes' : 'no' }}"
                    data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_show_sso') }}"
                >{{ $config['show_sso'] ? 'yes' : 'no' }}</span>
                <span
                    class="sr-only"
                    data-vb-field="sso_only"
                    data-vb-field-type="status"
                    data-vb-status="{{ $config['sso_only'] ? 'yes' : 'no' }}"
                    data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_sso_only') }}"
                >{{ $config['sso_only'] ? 'yes' : 'no' }}</span>
            @endif
            @if ($registerAvailable)
                <span
                    class="sr-only"
                    data-vb-field="show_register"
                    data-vb-field-type="status"
                    data-vb-status="{{ $config['show_register'] ? 'yes' : 'no' }}"
                    data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_show_register') }}"
                >{{ $config['show_register'] ? 'yes' : 'no' }}</span>
            @endif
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
            @unless ($ssoOnly)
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
                    <label class="{{ $labelClass }}" for="voodbuilder-auth-login-email">{{ __('voodbuilder::auth.email') }}</label>
                    <input
                        id="voodbuilder-auth-login-email"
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
                    <label class="{{ $labelClass }}" for="voodbuilder-auth-login-password">{{ __('voodbuilder::auth.password') }}</label>
                    <input
                        id="voodbuilder-auth-login-password"
                        type="password"
                        name="password"
                        @if ($preview) disabled @endif
                        class="{{ $inputClass }}"
                        autocomplete="current-password"
                        required
                    >
                    @if ($errorsBag->has('password'))
                        <p class="mt-1 text-sm text-red-600">{{ $errorsBag->first('password') }}</p>
                    @endif
                </div>

                <label class="flex items-center gap-2 text-sm text-vp-text-2">
                    <input type="checkbox" name="remember" value="1" @if ($preview) disabled @endif>
                    <span>{{ __('voodbuilder::auth.remember') }}</span>
                </label>

                <button
                    type="{{ $preview ? 'button' : 'submit' }}"
                    @if ($preview) data-voodbuilder-skip-cta="true" @endif
                    class="{{ $buttonClass }}"
                >{{ __('voodbuilder::auth.login') }}</button>
            </form>
            @endunless

            @if ($showSso)
                @if ($preview)
                    {{-- Static mirror of the companion button: the canvas shows the shape,
                         the published page runs the real include below. --}}
                    <div class="mt-6">
                        @unless ($ssoOnly)
                            <div class="flex items-center gap-4">
                                <span class="h-px flex-1 bg-vp-divider"></span>
                                <span class="text-xs uppercase tracking-wider text-vp-text-2">{{ __('filament-sso::filament-sso.or') }}</span>
                                <span class="h-px flex-1 bg-vp-divider"></span>
                            </div>
                        @endunless
                        <span class="{{ $ssoOnly ? '' : 'mt-4 ' }}inline-flex h-10 w-full items-center justify-center rounded-full border border-vp-divider px-5 text-sm font-medium text-vp-text-1">
                            {{ __('filament-sso::filament-sso.login') }}
                        </span>
                    </div>
                @else
                    @include('filament-sso::frontend-login-button', [
                        'redirectAfter' => $returnTo !== '' ? $returnTo : null,
                        'wrapClass' => 'mt-6',
                        'showDivider' => ! $ssoOnly,
                        'errorClass' => 'mb-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600',
                        'dividerClass' => 'flex items-center gap-4',
                        'lineClass' => 'h-px flex-1 bg-vp-divider',
                        'dividerLabelClass' => 'text-xs uppercase tracking-wider text-vp-text-2',
                        'buttonClass' => 'mt-4 inline-flex h-10 w-full items-center justify-center rounded-full border border-vp-divider px-5 text-sm font-medium text-vp-text-1 transition-colors hover:bg-vp-bg-alt',
                    ])
                @endif
            @endif
        @endif

        @if (! $ssoOnly && $registerAvailable && $config['show_register'])
            <p class="mt-6 text-center text-sm text-vp-text-2">
                {{ __('voodbuilder::auth.no_account') }}
                <a
                    href="{{ $preview ? '#' : $urls['register'] }}"
                    data-voodbuilder-skip-cta="true"
                    class="font-medium text-vp-brand-1 hover:text-vp-brand-2"
                >{{ __('voodbuilder::auth.create_account') }}</a>
            </p>
        @endif
    </div>
    </div>
</section>
