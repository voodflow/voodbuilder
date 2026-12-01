<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Support\ExternalAuth;
use Voodflow\Voodbuilder\Support\RegisteredUserRole;
use Voodflow\Voodbuilder\Support\SafeLocalRedirect;
use Voodflow\Voodbuilder\Support\SitePageResolver;
use Voodflow\Voodbuilder\Support\SitePageViewData;
use Voodflow\Voodbuilder\Support\VoodbuilderUrls;

/**
 * HTTP controller: Auth.
 */
class AuthController extends Controller
{
    public function showLogin(Request $request): View | RedirectResponse
    {
        // SSO-only installation: there is no password to ask for. When the screen
        // was authored in the builder it is still the page to show — the visitor
        // gets the provider button and one click reaches the IdP — so only the
        // packaged fallback, where nothing is designed, sends them away at once.
        // The page builder keeps `?edit`, and authoring never redirects.
        if (! $request->boolean('edit')
            && ExternalAuth::onlyExternal()
            && $this->authPage('login') === null) {
            return redirect()->away((string) ExternalAuth::loginUrl());
        }

        return $this->authView('login', 'voodbuilder::pages.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (ExternalAuth::onlyExternal()) {
            // The credentials of every account live at the provider. Refusing here
            // closes the form's route, not only its UI: a hand-made POST must not
            // authenticate against a local password that may still be in the table.
            return redirect(ExternalAuth::loginUrl() ?? VoodbuilderUrls::login());
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('voodbuilder::auth.failed')]);
        }

        $request->session()->regenerate();

        return $this->redirectAfterAuthRequest($request);
    }

    public function showRegister(): View | RedirectResponse
    {
        if (! config('voodbuilder.auth.registration_enabled', true)) {
            abort(404);
        }

        // SSO-only: accounts are created at the provider. Offering a local sign-up
        // there would mint a password that the login route refuses to accept — a
        // dead account, and on the wrong side of the policy.
        if (ExternalAuth::onlyExternal()) {
            return redirect()->away((string) ExternalAuth::loginUrl());
        }

        return $this->authView('register', 'voodbuilder::pages.auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (! config('voodbuilder.auth.registration_enabled', true)) {
            abort(404);
        }

        if (ExternalAuth::onlyExternal()) {
            return redirect(ExternalAuth::loginUrl() ?? VoodbuilderUrls::login());
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $userClass = config('auth.providers.users.model');

        /** @var User $user */
        $user = $userClass::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        RegisteredUserRole::assign($user);

        Auth::login($user);

        $request->session()->regenerate();

        return $this->redirectAfterAuthRequest($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(VoodbuilderUrls::home());
    }

    /**
     * Where the visitor lands once authenticated.
     *
     * The builder blocks post a `redirect` field so a login dropped in the middle
     * of a site returns to the page that hosts it instead of the configured
     * default. That value is user input: only a local path survives validation,
     * so a crafted form cannot turn the login into an open redirect.
     */
    protected function redirectAfterAuthRequest(Request $request): RedirectResponse
    {
        $requested = SafeLocalRedirect::path($request->input('redirect'));

        if ($requested !== null) {
            // An explicit destination wins over a `url.intended` left behind by a
            // middleware that sent the visitor to this page earlier.
            $request->session()->forget('url.intended');

            return redirect()->to($requested);
        }

        return redirect()->intended($this->redirectAfterAuth());
    }

    /**
     * Configured destination, kept as a string so a host application can override
     * it without touching the redirect response.
     */
    protected function redirectAfterAuth(): string
    {
        $route = (string) config('voodbuilder.auth.redirect_after_login', 'voodbuilder.account');

        return Route::has($route) ? route($route) : VoodbuilderUrls::home();
    }

    /**
     * Render the builder page designated for this auth screen, when there is a
     * published one, and the packaged view otherwise.
     *
     * The page is not a second URL: `login` and `register` are reserved prefixes,
     * so the catch-all never serves them — `/login` stays the only way in, and
     * the author edits the screen in the admin like any other page.
     *
     * Falling back to the packaged view is what keeps authentication working
     * when the page is a draft, was unpublished, or was deleted.
     */
    private function authView(string $screen, string $fallback): View
    {
        $page = $this->authPage($screen);

        if ($page === null) {
            return view($fallback);
        }

        app()->setLocale($page->locale);

        seo()->for($page);

        $page->loadMissing('credentials');

        return view('voodbuilder::pages.site-page', SitePageViewData::make($page));
    }

    private function authPage(string $screen): ?SitePage
    {
        $slug = config('voodbuilder.auth.pages.' . $screen);

        if (! is_string($slug) || $slug === '') {
            return null;
        }

        $page = SitePageResolver::publishedFromSlugOrNull($slug);

        // A page still on the rich editor would render its stored content, which is
        // exactly what the packaged view already does — and worse. Only a page built
        // in the visual editor can carry the auth blocks this setting exists for.
        return $page?->usesEditorBuilder() === true ? $page : null;
    }
}
