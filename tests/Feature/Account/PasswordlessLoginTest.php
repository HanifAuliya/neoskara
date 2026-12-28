<?php

declare(strict_types=1);

use App\Actions\Account\Passwordless\LoginCodeHasher;
use App\Actions\Account\Passwordless\LoginWithCode;
use App\Actions\Account\Passwordless\SendLoginCode;
use App\Enums\SubscriberStatus;
use App\Livewire\Account\Dashboard;
use App\Livewire\Account\SignIn;
use App\Mail\LoginCodeMail;
use App\Models\Cart;
use App\Models\LoginCode;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Cart\CartResolver;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;

beforeEach(function (): void {
    Mail::fake();
});

/** Mengirim kode lewat halaman masuk dan mengembalikan kode dari email yang terkirim. */
function requestLoginCode(string $email): string
{
    Livewire::test(SignIn::class)
        ->set('email', $email)
        ->call('sendCode')
        ->assertHasNoErrors()
        ->assertSet('sentTo', mb_strtolower($email));

    $code = null;
    Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code, $email): bool {
        $code = $mail->code;

        return $mail->hasTo(mb_strtolower($email));
    });

    return (string) $code;
}

function googleUser(string $id, string $email, bool $verified = true, string $name = 'Siti Rahma'): GoogleUser
{
    return (new GoogleUser)
        ->setRaw(['sub' => $id, 'email' => $email, 'email_verified' => $verified, 'name' => $name])
        ->map(['id' => $id, 'email' => $email, 'name' => $name]);
}

function enableGoogle(): void
{
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
        'services.google.redirect' => 'http://localhost/masuk/google/callback',
    ]);
}

it('shows the sign-in page with the promo email notice and the terms link, without a consent box', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee(__('store.auth.signin_intro'))
        ->assertSee(__('store.auth.auto_subscribe_notice'))
        ->assertSee('data-auto-subscribe-notice', false)
        ->assertDontSee('data-marketing-consent', false)
        ->assertDontSee('name="marketing_consent"', false)
        ->assertSee(route('pages.show', 'ketentuan-layanan'), false)
        ->assertSee(route('login.password'), false)
        ->assertDontSee('data-google-login', false);

    $this->get(route('pages.show', 'ketentuan-layanan'))->assertOk()->assertSee(__('store.terms.heading'));
});

it('shows the Google button only when Google is configured', function (): void {
    enableGoogle();

    $this->get(route('login'))->assertOk()->assertSee('data-google-login', false)->assertSee(__('store.auth.google_button'));
});

it('stores only a hash of the code and gives the same answer for any email', function (): void {
    User::factory()->create(['email' => 'pembeli@contoh.test']);
    User::factory()->admin()->create(['email' => 'admin@contoh.test']);

    $code = requestLoginCode('pembeli@contoh.test');
    $row = LoginCode::query()->where('email', 'pembeli@contoh.test')->sole();

    expect($code)->toMatch('/^\d{6}$/')
        ->and($row->code_hash)->not->toContain($code)
        ->and($row->code_hash)->toBe(LoginCodeHasher::hash('pembeli@contoh.test', $code))
        ->and($row->expires_at->between(now()->addMinutes(9), now()->addMinutes(10)))->toBeTrue();

    // Email baru: sama-sama sampai ke langkah kode. Admin: langkah sama, tapi tidak ada kode yang dikirim.
    Livewire::test(SignIn::class)->set('email', 'baru@contoh.test')->call('sendCode')->assertHasNoErrors()->assertSet('sentTo', 'baru@contoh.test');
    Livewire::test(SignIn::class)->set('email', 'admin@contoh.test')->call('sendCode')->assertHasNoErrors()->assertSet('sentTo', 'admin@contoh.test');

    Mail::assertSent(LoginCodeMail::class, fn (LoginCodeMail $mail): bool => $mail->hasTo('baru@contoh.test'));
    Mail::assertNotSent(LoginCodeMail::class, fn (LoginCodeMail $mail): bool => $mail->hasTo('admin@contoh.test'));
    expect(LoginCode::query()->where('email', 'admin@contoh.test')->exists())->toBeFalse();
});

it('logs an existing customer in with the right code and burns the code', function (): void {
    $user = User::factory()->create(['email' => 'pembeli@contoh.test']);

    $component = Livewire::test(SignIn::class)->set('email', 'Pembeli@Contoh.test')->call('sendCode');
    $code = (string) Mail::sent(LoginCodeMail::class)->last()->code;

    $component->set('code', $code)->call('verifyCode')->assertHasNoErrors()->assertRedirect(route('account'));

    $this->assertAuthenticatedAs($user);
    expect(LoginCode::query()->sole()->consumed_at)->not->toBeNull()
        ->and(User::query()->count())->toBe(1);

    auth()->logout();
    Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->set('code', $code)->call('verifyCode');
    $this->assertGuest();
});

it('creates a verified account without a password for a new email and adds it to the email list', function (): void {
    Notification::fake();

    $component = Livewire::test(SignIn::class)->set('email', 'siti.rahma@contoh.test')->call('sendCode');
    $code = (string) Mail::sent(LoginCodeMail::class)->last()->code;
    $component->set('code', $code)->call('verifyCode')->assertHasNoErrors()->assertRedirect(route('account'));

    $user = User::query()->sole();
    $subscriber = Subscriber::query()->sole();
    expect($user->email)->toBe('siti.rahma@contoh.test')
        ->and($user->name)->toBe('Siti Rahma')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->hasPassword())->toBeFalse()
        ->and($user->marketing_consent_at)->not->toBeNull()
        ->and($user->marketing_consent_ip)->toBe('127.0.0.1')
        ->and($subscriber->user_id)->toBe($user->id)
        ->and($subscriber->status)->toBe(SubscriberStatus::Subscribed)
        ->and($subscriber->source->value)->toBe('register')
        ->and($subscriber->consent_ip)->toBe('127.0.0.1');

    $this->assertAuthenticatedAs($user);
    Notification::assertNotSentTo($user, VerifyEmail::class);
});

it('verifies an existing unverified account once the code proves the email', function (): void {
    $user = User::factory()->unverified()->create(['email' => 'pembeli@contoh.test']);

    $component = Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->call('sendCode');
    $component->set('code', (string) Mail::sent(LoginCodeMail::class)->last()->code)->call('verifyCode')->assertHasNoErrors();

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});

it('never re-subscribes an existing customer who unsubscribed when they log in with a code', function (): void {
    $user = User::factory()->create(['email' => 'berhenti@contoh.test']);
    Subscriber::factory()->create([
        'email' => 'berhenti@contoh.test',
        'user_id' => $user->id,
        'status' => SubscriberStatus::Unsubscribed,
        'unsubscribed_at' => now(),
    ]);

    $component = Livewire::test(SignIn::class)->set('email', 'berhenti@contoh.test')->call('sendCode');
    $component->set('code', (string) Mail::sent(LoginCodeMail::class)->last()->code)->call('verifyCode')->assertHasNoErrors();

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->marketing_consent_at)->toBeNull()
        ->and(Subscriber::query()->sole()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('leaves an existing customer without consent off the email list when they log in', function (): void {
    $user = User::factory()->create(['email' => 'lama@contoh.test']);

    $component = Livewire::test(SignIn::class)->set('email', 'lama@contoh.test')->call('sendCode');
    $component->set('code', (string) Mail::sent(LoginCodeMail::class)->last()->code)->call('verifyCode')->assertHasNoErrors();

    expect($user->refresh()->marketing_consent_at)->toBeNull()
        ->and(Subscriber::query()->count())->toBe(0);
});

it('does not re-subscribe a new account whose email unsubscribed from the newsletter before', function (): void {
    Subscriber::factory()->create(['email' => 'pernah@contoh.test', 'status' => SubscriberStatus::Unsubscribed, 'unsubscribed_at' => now()]);

    $component = Livewire::test(SignIn::class)->set('email', 'pernah@contoh.test')->call('sendCode');
    $component->set('code', (string) Mail::sent(LoginCodeMail::class)->last()->code)->call('verifyCode')->assertHasNoErrors();

    expect(Subscriber::query()->sole()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('refuses a wrong code and locks the code after five wrong attempts', function (): void {
    User::factory()->create(['email' => 'pembeli@contoh.test']);

    $component = Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->call('sendCode');
    $code = (string) Mail::sent(LoginCodeMail::class)->last()->code;
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $attempt) {
        $component->set('code', $wrong)->call('verifyCode')->assertHasErrors(['code' => __('store.auth.code_invalid')]);
    }

    expect(LoginCode::query()->sole()->attempts)->toBe(5);

    $component->set('code', $code)->call('verifyCode')->assertHasErrors(['code' => __('store.auth.code_invalid')]);
    $this->assertGuest();
});

it('refuses an expired code', function (): void {
    User::factory()->create(['email' => 'pembeli@contoh.test']);

    $component = Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->call('sendCode');
    $code = (string) Mail::sent(LoginCodeMail::class)->last()->code;

    $this->travel(11)->minutes();

    $component->set('code', $code)->call('verifyCode')->assertHasErrors(['code' => __('store.auth.code_invalid')]);
    $this->assertGuest();
});

it('invalidates the previous code when a new one is requested', function (): void {
    $component = Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->call('sendCode');
    $first = (string) Mail::sent(LoginCodeMail::class)->last()->code;

    $component->call('resendCode')->assertHasNoErrors();
    $second = (string) Mail::sent(LoginCodeMail::class)->last()->code;

    expect(LoginCode::query()->count())->toBe(1);

    if ($first !== $second) {
        $component->set('code', $first)->call('verifyCode')->assertHasErrors('code');
    }
    $component->set('code', $second)->call('verifyCode')->assertHasNoErrors();
    $this->assertAuthenticated();
});

it('rate limits sending codes per email and per IP', function (): void {
    foreach (range(1, 3) as $i) {
        Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->call('sendCode')->assertHasNoErrors();
    }
    Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->call('sendCode')->assertHasErrors('email');
    Mail::assertSentCount(3);

    RateLimiter::clear('login-code-send:'.hash('sha256', 'pembeli@contoh.test'));
    foreach (range(1, 7) as $i) {
        Livewire::test(SignIn::class)->set('email', "orang{$i}@contoh.test")->call('sendCode')->assertHasNoErrors();
    }
    Livewire::test(SignIn::class)->set('email', 'lagi@contoh.test')->call('sendCode')->assertHasErrors('email');
});

it('rate limits code checks per IP', function (): void {
    $component = Livewire::test(SignIn::class)->set('email', 'pembeli@contoh.test')->call('sendCode');

    RateLimiter::increment('login-code-verify-ip:127.0.0.1', 600, 30);

    $component->set('code', (string) Mail::sent(LoginCodeMail::class)->last()->code)
        ->call('verifyCode')
        ->assertHasErrors(['code']);
    $this->assertGuest();
    expect(LoginCode::query()->sole()->attempts)->toBe(0);
});

it('never logs an admin in with a code', function (): void {
    $admin = User::factory()->admin()->create(['email' => 'admin@contoh.test']);
    $code = '123456';
    LoginCode::query()->create([
        'email' => 'admin@contoh.test',
        'code_hash' => LoginCodeHasher::hash('admin@contoh.test', $code),
        'attempts' => 0,
        'expires_at' => now()->addMinutes(10),
    ]);

    Livewire::test(SignIn::class)
        ->set('email', 'admin@contoh.test')
        ->call('sendCode')
        ->set('code', $code)
        ->call('verifyCode')
        ->assertHasErrors('code');

    $this->assertGuest();
    expect($admin->refresh()->is_admin)->toBeTrue()
        ->and($admin->marketing_consent_at)->toBeNull()
        ->and(Subscriber::query()->count())->toBe(0);
});

it('merges the guest cart when logging in with a code', function (): void {
    $user = User::factory()->create(['email' => 'pembeli@contoh.test']);
    $variant = catalogProduct([], [['M', 'hitam', 150000, 5]])->variants()->firstOrFail();
    $token = str_repeat('a1', 20);
    $guestCart = Cart::query()->create(['session_token' => CartResolver::hash($token), 'expires_at' => now()->addDays(30)]);
    $guestCart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);

    app(SendLoginCode::class)->handle('pembeli@contoh.test', '198.51.100.7');
    $code = (string) Mail::sent(LoginCodeMail::class)->last()->code;

    request()->cookies->set(config('cart.guest_cookie'), $token);
    app(LoginWithCode::class)->handle('pembeli@contoh.test', $code, '198.51.100.7');

    $this->assertAuthenticatedAs($user);
    expect(Cart::query()->find($guestCart->id))->toBeNull()
        ->and((int) $user->refresh()->cart?->items()->sum('quantity'))->toBe(2);
});

it('lets a passwordless customer set a password and delete the account by typing the email', function (): void {
    $user = User::factory()->create(['email' => 'pembeli@contoh.test', 'password' => null]);

    Livewire::actingAs($user)->test(Dashboard::class)
        ->assertSee(__('store.account.no_password_yet'))
        ->set('password', 'rahasiaBaru123')
        ->set('password_confirmation', 'rahasiaBaru123')
        ->call('changePassword')
        ->assertHasNoErrors();

    expect($user->refresh()->hasPassword())->toBeTrue();

    $other = User::factory()->create(['email' => 'lain@contoh.test', 'password' => null]);
    Livewire::actingAs($other)->test(Dashboard::class)
        ->set('delete_password', 'salah@contoh.test')
        ->call('deleteAccount')
        ->assertHasErrors(['delete_password' => __('store.account.delete_email_mismatch')])
        ->set('delete_password', 'lain@contoh.test')
        ->call('deleteAccount')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    expect(User::query()->whereKey($other->id)->exists())->toBeFalse();
});

it('redirects to Google with a state', function (): void {
    enableGoogle();

    $response = $this->post(route('login.google'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toStartWith('https://accounts.google.com/')
        ->and($response->headers->get('Location'))->toContain('state=')
        ->and(session('state'))->not->toBeEmpty();
});

it('hides the Google routes when Google is not configured', function (): void {
    $this->post(route('login.google'))->assertNotFound();
    $this->get(route('login.google.callback'))->assertNotFound();
});

it('rejects a Google callback whose state does not match the session', function (): void {
    enableGoogle();

    $this->withSession(['state' => 'state-asli'])
        ->get(route('login.google.callback', ['state' => 'state-palsu', 'code' => 'abc']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('login_error', __('store.auth.google_failed'));

    $this->assertGuest();
});

it('creates a verified customer from a Google sign-in and adds it to the email list', function (): void {
    enableGoogle();
    Socialite::shouldReceive('driver->user')->andReturn(googleUser('g-123', 'Siti@Gmail.com'));

    $this->get(route('login.google.callback'))->assertRedirect(route('account'));

    $user = User::query()->sole();
    $subscriber = Subscriber::query()->sole();
    expect($user->email)->toBe('siti@gmail.com')
        ->and($user->google_id)->toBe('g-123')
        ->and($user->name)->toBe('Siti Rahma')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->marketing_consent_at)->not->toBeNull()
        ->and($user->marketing_consent_ip)->toBe('127.0.0.1')
        ->and($subscriber->user_id)->toBe($user->id)
        ->and($subscriber->email)->toBe('siti@gmail.com')
        ->and($subscriber->status)->toBe(SubscriberStatus::Subscribed)
        ->and($subscriber->source->value)->toBe('register');
    $this->assertAuthenticatedAs($user);
});

it('links Google to an existing account by verified email without changing its promo choice', function (): void {
    enableGoogle();
    $user = User::factory()->create(['email' => 'siti@gmail.com', 'password' => 'rahasia12345']);
    Subscriber::factory()->create(['email' => 'siti@gmail.com', 'user_id' => $user->id, 'status' => SubscriberStatus::Unsubscribed, 'unsubscribed_at' => now()]);
    Socialite::shouldReceive('driver->user')->andReturn(googleUser('g-123', 'siti@gmail.com'));

    $this->get(route('login.google.callback'))->assertRedirect(route('account'));

    expect($user->refresh()->google_id)->toBe('g-123')
        ->and($user->marketing_consent_at)->toBeNull()
        ->and(Subscriber::query()->sole()->status)->toBe(SubscriberStatus::Unsubscribed);
    $this->assertAuthenticatedAs($user);
});

it('refuses a Google account whose email is not verified', function (): void {
    enableGoogle();
    User::factory()->create(['email' => 'siti@gmail.com']);
    Socialite::shouldReceive('driver->user')->andReturn(googleUser('g-123', 'siti@gmail.com', verified: false));

    $this->get(route('login.google.callback'))->assertRedirect(route('login'))->assertSessionHas('login_error');

    $this->assertGuest();
    expect(User::query()->where('google_id', 'g-123')->exists())->toBeFalse();
});

it('does not take over an account linked to another Google account', function (): void {
    enableGoogle();
    User::factory()->create(['email' => 'siti@gmail.com', 'google_id' => 'g-asli']);
    Socialite::shouldReceive('driver->user')->andReturn(googleUser('g-lain', 'siti@gmail.com'));

    $this->get(route('login.google.callback'))->assertRedirect(route('login'))->assertSessionHas('login_error');
    $this->assertGuest();
});

it('never logs an admin in via Google', function (): void {
    enableGoogle();
    $admin = User::factory()->admin()->create(['email' => 'admin@gmail.com']);
    Socialite::shouldReceive('driver->user')->andReturn(googleUser('g-admin', 'admin@gmail.com'));

    $this->get(route('login.google.callback'))->assertRedirect(route('login'))->assertSessionHas('login_error');

    $this->assertGuest();
    expect($admin->refresh()->google_id)->toBeNull()
        ->and($admin->marketing_consent_at)->toBeNull()
        ->and(Subscriber::query()->count())->toBe(0);
});
