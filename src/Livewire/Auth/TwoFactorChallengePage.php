<?php

declare(strict_types=1);

namespace Ptah\Livewire\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Ptah\Models\UserPreference;
use Ptah\Services\Auth\TwoFactorService;
use Ptah\Support\AppearancePresets;
use Ptah\Support\PtahGuard;

#[Layout('ptah::layouts.forge-auth')]
class TwoFactorChallengePage extends Component
{
    #[Rule('required|string')]
    public string $code = '';

    public bool $usingRecovery = false;

    public string $errorMsg = '';

    /** 'email' or 'totp' (1.64.0): the text, and "resend" only for e-mail. */
    public string $method = 'totp';

    /** The sign-in's own notice (code sent / could not send), shown once. */
    public string $notice = '';

    public bool $noticeOk = true;

    public function mount(): void
    {
        if (! Session::has('ptah.2fa.user_id')) {
            $this->redirect(route('ptah.auth.login'), navigate: true);

            return;
        }

        $user = PtahGuard::findUser(Session::get('ptah.2fa.user_id'));
        $this->method = $user?->getAttribute('two_factor_type') === 'email' ? 'email' : 'totp';

        $notice = Session::pull('ptah.2fa.notice');
        if (is_array($notice)) {
            $this->notice = (string) ($notice['text'] ?? '');
            $this->noticeOk = (bool) ($notice['ok'] ?? true);
        }
    }

    public function verify(TwoFactorService $twoFactor): void
    {
        $this->validate();
        $this->errorMsg = '';

        $userId = Session::get('ptah.2fa.user_id');

        // Throttle code attempts to prevent brute-forcing the 6-digit code.
        $throttleKey = 'ptah-2fa|'.$userId.'|'.request()->ip();

        // Um teto por usuario tambem: o limite por usuario+IP se multiplicava
        // com rotacao de IP (1.41.11).
        $userKey = 'ptah-2fa-user|'.$userId;

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($userKey, 10)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($userKey));
            $this->errorMsg = trans('ptah::ui.auth_too_many_attempts', ['seconds' => $seconds]);

            return;
        }

        // From the ptah guard's own provider — `auth.providers.users.model`
        // was the wrong model on a host whose admins use another provider (1.53.0).
        $user = PtahGuard::findUser($userId) ?? abort(404);

        $valid = false;

        if ($this->usingRecovery) {
            $valid = $twoFactor->verifyRecoveryCode($user, trim($this->code));
        } elseif ($user->getAttribute('two_factor_type') === 'email') {
            $valid = $twoFactor->verifyEmailCode($user, trim($this->code));
        } else {
            $valid = $twoFactor->verifyTotp($user, trim($this->code));
        }

        if (! $valid) {
            RateLimiter::hit($throttleKey);
            RateLimiter::hit($userKey, 900);

            // O codigo por e-mail morre depois de 5 erros: sem isso, seguia
            // valendo ate expirar enquanto alguem tentava (1.41.11).
            if ($user->getAttribute('two_factor_type') === 'email' && RateLimiter::attempts($userKey) >= 5) {
                $twoFactor->forgetEmailCode($user);
            }
            $this->errorMsg = trans('ptah::ui.two_fa_code_invalid');
            $this->reset('code');

            return;
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($userKey);
        Session::forget(['ptah.2fa.user_id', 'ptah.2fa.notice']);
        // login() fires the Login event itself, with the right guard name —
        // the manual event(new Login('web', …)) fired it twice, always as 'web'.
        PtahGuard::guard()->login($user);
        Session::regenerate();

        // Same seed/refresh as LoginPage::login() for the non-2FA path — this IS
        // the other half of "login", and without it a 2FA user's browser would
        // never pick up their saved theme on the login screen.
        AppearancePresets::queueCookie(AppearancePresets::sanitize(UserPreference::get($userId, 'theme')));

        $this->redirect(config('ptah.auth.home', '/dashboard'), navigate: true);
    }

    public function sendEmailCode(TwoFactorService $twoFactor): void
    {
        $userId = Session::get('ptah.2fa.user_id');

        // Throttle code sends to prevent email bombing (an attacker repeatedly
        // triggering this action to flood the victim's inbox). Same key shape
        // as the verify() throttle, scoped by user+IP, own bucket/limit.
        $sendThrottleKey = 'ptah-2fa-send|'.$userId.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($sendThrottleKey, 3)) {
            $seconds = RateLimiter::availableIn($sendThrottleKey);
            $this->errorMsg = trans('ptah::ui.two_fa_email_rate_limited', ['seconds' => $seconds]);

            return;
        }

        RateLimiter::hit($sendThrottleKey, 60);

        $user = PtahGuard::findUser($userId) ?? abort(404);
        $twoFactor->sendEmailCode($user);
        session()->flash('code_sent', trans('ptah::ui.two_fa_email_sent', ['email' => $user->getAttribute('email')]));
    }

    public function render()
    {
        return view('ptah::livewire.auth.two-factor-challenge');
    }
}
