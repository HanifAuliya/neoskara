<?php

declare(strict_types=1);

use App\Enums\SubscriberSource;
use App\Enums\SubscriberStatus;
use App\Livewire\Account\Register;
use App\Livewire\Account\VerifyEmailNotice;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function verificationUrl(User $user): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);
}

function registerCustomer(array $overrides = []): Testable
{
    $data = [...['name' => 'Siti', 'email' => 'Siti@Contoh.test', 'password' => 'rahasia12345', 'password_confirmation' => 'rahasia12345'], ...$overrides];

    $component = Livewire::test(Register::class);
    foreach ($data as $key => $value) {
        $component->set($key, $value);
    }

    return $component->call('register');
}

it('shows the register page with the promo email notice and no consent box', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee(__('store.auth.auto_subscribe_notice'))
        ->assertDontSee('wire:model="marketingConsent"', false);
});

it('registers and sends a verification email', function (): void {
    Notification::fake();

    registerCustomer()->assertHasNoErrors()->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'siti@contoh.test')->firstOrFail();
    expect($user->is_admin)->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeFalse();

    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

it('records consent at registration but only subscribes after the email is verified', function (): void {
    Notification::fake();

    registerCustomer()->assertHasNoErrors();

    $user = User::query()->where('email', 'siti@contoh.test')->firstOrFail();
    expect($user->marketing_consent_at)->not->toBeNull()
        ->and($user->marketing_consent_ip)->toBe('127.0.0.1')
        ->and(Subscriber::query()->count())->toBe(0);

    $this->actingAs($user)->get(verificationUrl($user))->assertRedirect(route('account'));

    $subscriber = Subscriber::query()->sole();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($subscriber->user_id)->toBe($user->id)
        ->and($subscriber->email)->toBe('siti@contoh.test')
        ->and($subscriber->status)->toBe(SubscriberStatus::Subscribed)
        ->and($subscriber->source)->toBe(SubscriberSource::Register)
        ->and($subscriber->consent_ip)->toBe('127.0.0.1');
});

it('does not re-subscribe a new account whose email unsubscribed from the newsletter before', function (): void {
    Notification::fake();
    Subscriber::factory()->unsubscribed()->create(['email' => 'siti@contoh.test']);

    registerCustomer()->assertHasNoErrors();
    $user = User::query()->where('email', 'siti@contoh.test')->firstOrFail();
    $this->actingAs($user)->get(verificationUrl($user));

    expect(Subscriber::query()->sole()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('does not subscribe a verified customer who did not consent', function (): void {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(verificationUrl($user))->assertRedirect(route('account'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(Subscriber::query()->count())->toBe(0);
});

it('links an earlier newsletter signup to the new account once verified', function (): void {
    $pending = Subscriber::factory()->pending()->create(['email' => 'siti@contoh.test']);
    $user = User::factory()->unverified()->create(['email' => 'siti@contoh.test']);
    $user->forceFill(['marketing_consent_at' => now(), 'marketing_consent_ip' => '10.0.0.1'])->save();

    $this->actingAs($user)->get(verificationUrl($user));

    expect($pending->fresh()->user_id)->toBe($user->id)
        ->and($pending->fresh()->status)->toBe(SubscriberStatus::Subscribed)
        ->and(Subscriber::query()->count())->toBe(1);
});

it('rejects a verification link for another account or with a bad signature', function (): void {
    $user = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();

    $this->actingAs($other)->get(verificationUrl($user))->assertForbidden();
    $this->actingAs($user)->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('validates name, email and password strength', function (array $overrides, string $field): void {
    User::factory()->create(['email' => 'ada@contoh.test']);

    registerCustomer($overrides)->assertHasErrors([$field]);
})->with([
    'nama kosong' => [['name' => ''], 'name'],
    'email tidak valid' => [['email' => 'bukan-email'], 'email'],
    'email sudah dipakai (beda huruf besar)' => [['email' => 'ADA@contoh.test'], 'email'],
    'password pendek' => [['password' => 'abc123', 'password_confirmation' => 'abc123'], 'password'],
    'password tanpa angka' => [['password' => 'rahasiasekali', 'password_confirmation' => 'rahasiasekali'], 'password'],
    'konfirmasi beda' => [['password_confirmation' => 'lain12345678'], 'password'],
]);

it('rate limits registrations per IP', function (): void {
    Notification::fake();

    foreach (range(1, 5) as $i) {
        registerCustomer(['email' => "orang{$i}@contoh.test"])->assertHasNoErrors();
        auth()->logout();
    }

    registerCustomer(['email' => 'orang6@contoh.test'])->assertHasErrors(['email']);
    expect(User::query()->where('email', 'orang6@contoh.test')->exists())->toBeFalse();
});

it('lets an unverified customer resend the verification email a few times', function (): void {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('verification.notice'))->assertOk()->assertSee($user->email);

    $component = Livewire::actingAs($user)->test(VerifyEmailNotice::class);
    foreach (range(1, 3) as $i) {
        $component->call('resend')->assertSet('message', __('store.auth.verify_resent'));
    }
    $component->call('resend');
    expect($component->get('message'))->toContain('Terlalu banyak');

    Notification::assertSentToTimes($user, VerifyEmailNotification::class, 3);
});

it('sends unverified customers from the account page to the verification notice', function (): void {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('account'))
        ->assertRedirect(route('verification.notice'));
});
