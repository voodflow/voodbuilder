@php
    // The canvas always renders the signed-in card: it is the surface an author
    // styles. A placeholder persona stands in for the editor's own identity, which
    // must not be frozen into the saved page.
    $displayName = $preview ? __('voodbuilder::blocks.auth.preview_name') : $name;
    $displayEmail = $preview ? __('voodbuilder::blocks.auth.preview_email') : $email;
    $signedIn = $preview || $user !== null;

    $buttonClass = 'inline-flex h-10 items-center justify-center rounded-full px-5 text-sm font-medium transition-colors';
@endphp

<section class="mx-auto w-full max-w-md">
    {{-- Padding on an inner wrapper: the canvas pins the class list of the replaced
         root node, so a root utility added later never reaches a saved page. --}}
    <div class="py-20">
    <div class="rounded-2xl border border-vp-divider bg-vp-bg-elv p-6">
        @if ($preview)
            <span
                class="sr-only"
                data-vb-field="show_email"
                data-vb-field-type="status"
                data-vb-status="{{ $config['show_email'] ? 'yes' : 'no' }}"
                data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_show_email') }}"
            >{{ $config['show_email'] ? 'yes' : 'no' }}</span>
            <span
                class="sr-only"
                data-vb-field="show_account_link"
                data-vb-field-type="status"
                data-vb-status="{{ $config['show_account_link'] ? 'yes' : 'no' }}"
                data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_show_account_link') }}"
            >{{ $config['show_account_link'] ? 'yes' : 'no' }}</span>
            @if ($urls['logout'] !== null)
                <span
                    class="sr-only"
                    data-vb-field="show_logout"
                    data-vb-field-type="status"
                    data-vb-status="{{ $config['show_logout'] ? 'yes' : 'no' }}"
                    data-vb-field-label="{{ __('voodbuilder::pro.editor.blocks.auth_show_logout') }}"
                >{{ $config['show_logout'] ? 'yes' : 'no' }}</span>
            @endif
        @endif

        @if ($signedIn)
            <p class="text-sm text-vp-text-2">{{ __('voodbuilder::blocks.auth.signed_in_as') }}</p>
            <p class="mt-1 text-lg font-semibold text-vp-text-1">{{ $displayName }}</p>

            @if ($config['show_email'])
                <p class="mt-1 text-sm text-vp-text-2">{{ $displayEmail }}</p>
            @endif

            <div class="mt-5 flex flex-wrap items-center gap-3">
                @if ($config['show_account_link'])
                    <a
                        href="{{ $preview ? '#' : $urls['account'] }}"
                        data-voodbuilder-skip-cta="true"
                        class="{{ $buttonClass }} bg-vp-brand-3 text-white hover:bg-vp-brand-2"
                    >{{ __('voodbuilder::blocks.auth.go_account') }}</a>
                @endif

                @if ($config['show_logout'] && $urls['logout'] !== null)
                    <form
                        @if ($preview)
                            action="#" onsubmit="return false;"
                        @else
                            method="POST" action="{{ $urls['logout'] }}"
                        @endif
                    >
                        @unless ($preview)
                            @csrf
                        @endunless
                        <button
                            type="{{ $preview ? 'button' : 'submit' }}"
                            @if ($preview) data-voodbuilder-skip-cta="true" @endif
                            class="{{ $buttonClass }} border border-vp-divider text-vp-text-1 hover:bg-vp-bg-alt"
                        >{{ __('voodbuilder::auth.logout') }}</button>
                    </form>
                @endif
            </div>
        @else
            <p class="text-sm text-vp-text-2">{{ __('voodbuilder::blocks.auth.signed_out') }}</p>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <a
                    href="{{ $urls['login'] }}"
                    data-voodbuilder-skip-cta="true"
                    class="{{ $buttonClass }} bg-vp-brand-3 text-white hover:bg-vp-brand-2"
                >{{ __('voodbuilder::blocks.auth.go_login') }}</a>

                @if ($registerAvailable)
                    <a
                        href="{{ $urls['register'] }}"
                        data-voodbuilder-skip-cta="true"
                        class="{{ $buttonClass }} border border-vp-divider text-vp-text-1 hover:bg-vp-bg-alt"
                    >{{ __('voodbuilder::auth.create_account') }}</a>
                @endif
            </div>
        @endif
    </div>
    </div>
</section>
