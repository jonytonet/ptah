<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Auth;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\Auth\LoginPage;
use Ptah\Livewire\Auth\TwoFactorChallengePage;
use Ptah\Mail\TwoFactorCodeMail;
use Ptah\Tests\TestCase;

class AtSignInTestUser extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = ['name', 'email', 'password', 'two_factor_type', 'two_factor_confirmed_at'];

    protected $hidden = ['password', 'remember_token'];
}

/**
 * Two-factor by e-mail (1.64.0): the code goes out WITH the sign-in — before,
 * nothing was sent until the user found "resend" on the code screen. The
 * screen says how the code arrives, and offers "resend" only to e-mail users
 * (an authenticator user got an e-mail code the screen then refused).
 */
class EmailTwoFactorAtSignInTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('ptah.modules.auth', true);
        // The React/Vue auth API (/ptah/api/auth/*).
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('auth.providers.users.model', AtSignInTestUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.providers.users.model' => AtSignInTestUser::class]);
    }

    private function user(string $type): AtSignInTestUser
    {
        return AtSignInTestUser::create([
            'name' => 'Ana', 'email' => 'ana@example.com', 'password' => Hash::make('secret'),
            'two_factor_type' => $type, 'two_factor_confirmed_at' => now(),
        ]);
    }

    private function signIn(): void
    {
        Livewire::test(LoginPage::class)
            ->set('email', 'ana@example.com')
            ->set('password', 'secret')
            ->call('login');
    }

    #[Test]
    public function an_email_user_gets_the_code_with_the_sign_in_and_the_screen_says_so(): void
    {
        Mail::fake();
        $user = $this->user('email');

        $this->signIn();

        Mail::assertSent(TwoFactorCodeMail::class, 1);
        $this->assertSame($user->id, session('ptah.2fa.user_id'));

        Livewire::test(TwoFactorChallengePage::class)
            ->assertSet('method', 'email')
            ->assertSet('noticeOk', true)
            ->assertSee('ana@example.com')
            ->assertSee(__('ptah::ui.two_fa_email_subtitle'))
            ->assertSee(__('ptah::ui.two_fa_resend_email'));

        // The notice is shown once.
        $this->assertNull(session('ptah.2fa.notice'));
    }

    #[Test]
    public function an_authenticator_user_gets_no_mail_and_no_resend_link(): void
    {
        Mail::fake();
        $this->user('totp');

        $this->signIn();

        Mail::assertNothingSent();
        Livewire::test(TwoFactorChallengePage::class)
            ->assertSet('method', 'totp')
            ->assertSee(__('ptah::ui.two_fa_totp_subtitle'))
            ->assertDontSee(__('ptah::ui.two_fa_resend_email'));
    }

    #[Test]
    public function a_mail_failure_does_not_block_the_sign_in(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $this->user('email');

        $this->signIn();

        $this->assertNotNull(session('ptah.2fa.user_id'), 'Still on the way to the code screen.');
        Livewire::test(TwoFactorChallengePage::class)
            ->assertSet('noticeOk', false)
            ->assertSee(__('ptah::ui.two_fa_email_send_failed'));
    }

    #[Test]
    public function the_api_tells_react_and_vue_the_method_and_hands_the_notice_once(): void
    {
        Mail::fake();
        $this->user('email');
        $this->signIn();

        $first = $this->getJson('/ptah/api/auth/config')->assertOk()->json();
        $this->assertSame('email', $first['two_factor_method']);
        $this->assertTrue($first['two_factor_notice']['ok']);
        $this->assertStringContainsString('ana@example.com', $first['two_factor_notice']['text']);

        $this->assertNull($this->getJson('/ptah/api/auth/config')->json('two_factor_notice'));
    }
}
