<?php

declare(strict_types=1);

namespace Ptah\Livewire\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Ptah\Models\UserPreference;
use Ptah\Services\Auth\TwoFactorService;
use Ptah\Services\Company\CompanyService;
use Ptah\Support\AppearancePresets;
use Ptah\Support\PtahGuard;

#[Layout('ptah::layouts.forge-auth')]
class LoginPage extends Component
{
    #[Rule('required|email')]
    public string $email = '';

    #[Rule('required|string')]
    public string $password = '';

    public bool $remember = false;

    public string $errorMessage = '';

    public function mount(): void
    {
        if (PtahGuard::guard()->check()) {
            $this->redirect(config('ptah.auth.home', '/dashboard'), navigate: true);
        }
    }

    public function login(TwoFactorService $twoFactor): void
    {
        $this->validate();
        $this->errorMessage = '';

        $throttleKey = Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->errorMessage = trans('ptah::ui.auth_too_many_attempts', ['seconds' => $seconds]);

            return;
        }

        // ptah.auth.remember_me (1.50.0, never read before): false = no "remember me".
        $remember = $this->remember && (bool) config('ptah.auth.remember_me', true);

        // The ptah guard (`ptah.auth.guard`), not the application default (1.53.0).
        if (! PtahGuard::guard()->attempt(['email' => $this->email, 'password' => $this->password], $remember)) {
            RateLimiter::hit($throttleKey);
            $this->errorMessage = trans('ptah::ui.auth_invalid_credentials');
            $this->reset('password');

            return;
        }

        RateLimiter::clear($throttleKey);

        $user = PtahGuard::user();

        // 2FA active → redirect to the challenge
        if ($twoFactor->isEnabled($user)) {
            Session::put('ptah.2fa.user_id', $user->getKey());
            // 2FA by e-mail (1.64.0): the code goes out with the sign-in. Before,
            // nothing was sent until the user found "resend" on the next screen.
            // A mail failure does not block the sign-in: the screen says so and
            // "resend" is there. A session key, not a flash: the React/Vue page
            // load would eat a flash before the screen asks for it.
            if ($user->getAttribute('two_factor_type') === 'email') {
                try {
                    $twoFactor->sendEmailCode($user);
                    Session::put('ptah.2fa.notice', ['ok' => true, 'text' => trans('ptah::ui.two_fa_email_sent', ['email' => $user->getAttribute('email')])]);
                } catch (\Throwable $e) {
                    report($e);
                    Session::put('ptah.2fa.notice', ['ok' => false, 'text' => trans('ptah::ui.two_fa_email_send_failed')]);
                }
            }
            PtahGuard::guard()->logout();
            $this->redirect(route('ptah.auth.two-factor'));

            return;
        }

        Session::regenerate();

        // Seed/refresh the ptah_appearance cookie from whatever is already saved in
        // the database — covers a user who saved a preference long ago and will
        // never touch the Aparência tab again, so the NEXT login screen (this
        // browser) already renders in their theme instead of always the default.
        AppearancePresets::queueCookie(AppearancePresets::sanitize(UserPreference::get($user->id, 'theme')));

        // Set the active company in the session (is_default → first active → first of all)
        app(CompanyService::class)->initSession();

        $this->redirect(config('ptah.auth.home', '/dashboard'), navigate: true);
    }

    public function render()
    {
        return view('ptah::livewire.auth.login');
    }
}
