<?php

declare(strict_types=1);

use App\Enums\SubscriberSource;
use App\Enums\SubscriberStatus;
use App\Livewire\Newsletter\SignupForm;
use App\Mail\NewsletterConfirmationMail;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('shows the signup form in the newsletter block on the home page', function (): void {
    $this->get(route('home'))->assertOk()->assertSeeLivewire(SignupForm::class);
});

it('creates a pending subscriber and sends a confirmation email (double opt-in)', function (): void {
    Mail::fake();

    Livewire::test(SignupForm::class)
        ->set('email', ' Baru@Contoh.TEST ')
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSee(__('store.newsletter.check_email'));

    $subscriber = Subscriber::query()->sole();
    expect($subscriber->email)->toBe('baru@contoh.test')
        ->and($subscriber->status)->toBe(SubscriberStatus::Pending)
        ->and($subscriber->source)->toBe(SubscriberSource::Newsletter)
        ->and($subscriber->consent_ip)->toBe('127.0.0.1')
        ->and($subscriber->confirmed_at)->toBeNull();

    Mail::assertQueued(NewsletterConfirmationMail::class, fn (NewsletterConfirmationMail $mail): bool => $mail->hasTo('baru@contoh.test'));
});

it('answers the same way for an address that is already subscribed, without emailing it', function (): void {
    Mail::fake();
    Subscriber::factory()->create(['email' => 'lama@contoh.test']);

    Livewire::test(SignupForm::class)->set('email', 'lama@contoh.test')->call('subscribe')->assertSet('sent', true);

    Mail::assertNothingQueued();
    expect(Subscriber::query()->sole()->status)->toBe(SubscriberStatus::Subscribed);
});

it('ignores bots that fill the hidden field', function (): void {
    Mail::fake();

    Livewire::test(SignupForm::class)->set('email', 'bot@contoh.test')->set('website', 'http://spam')->call('subscribe')->assertSet('sent', true);

    expect(Subscriber::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rate limits newsletter signups per IP', function (): void {
    Mail::fake();

    foreach (range(1, 5) as $i) {
        Livewire::test(SignupForm::class)->set('email', "orang{$i}@contoh.test")->call('subscribe')->assertHasNoErrors();
    }

    Livewire::test(SignupForm::class)->set('email', 'orang6@contoh.test')->call('subscribe')->assertHasErrors(['email']);
    expect(Subscriber::query()->count())->toBe(5);
});

it('confirms a subscription only after the button on the signed page is clicked', function (): void {
    $subscriber = Subscriber::factory()->pending()->create();
    $url = $subscriber->confirmUrl();

    // Membuka tautan saja (mis. oleh pemindai tautan di aplikasi email) belum mengonfirmasi.
    $this->get($url)->assertOk()->assertSee(__('store.newsletter.confirm_button'));
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Pending);

    $this->post($url)->assertRedirect($url);
    $this->get($url)->assertSee(__('store.newsletter.confirmed_text'));

    $subscriber->refresh();
    expect($subscriber->status)->toBe(SubscriberStatus::Subscribed)
        ->and($subscriber->confirmed_at)->not->toBeNull()
        ->and($subscriber->consent_at)->not->toBeNull();
});

it('refuses to confirm through an unsigned POST', function (): void {
    $subscriber = Subscriber::factory()->pending()->create();

    $this->post(route('newsletter.confirm.submit', ['token' => $subscriber->unsubscribe_token]))->assertForbidden();
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Pending);
});

it('rejects a tampered or expired confirmation link', function (): void {
    $subscriber = Subscriber::factory()->pending()->create();

    $this->get(route('newsletter.confirm', ['token' => $subscriber->unsubscribe_token]))
        ->assertOk()
        ->assertSee(__('store.newsletter.confirm_invalid'));

    $url = $subscriber->confirmUrl();
    $this->travel(8)->days();
    $this->get($url)->assertSee(__('store.newsletter.confirm_invalid'));
});

it('does not re-subscribe someone who unsubscribed through an old confirmation link', function (): void {
    $subscriber = Subscriber::factory()->unsubscribed()->create();

    $this->get($subscriber->confirmUrl())->assertSee(__('store.newsletter.confirm_invalid'));
    $this->post($subscriber->confirmUrl());

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('asks before unsubscribing from the link in an email', function (): void {
    $subscriber = Subscriber::factory()->create(['email' => 'pergi@contoh.test']);

    $this->get($subscriber->unsubscribeUrl())
        ->assertOk()
        ->assertSee('pergi@contoh.test')
        ->assertSee(__('store.newsletter.unsubscribe_button'));

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Subscribed);
});

it('unsubscribes with the button and clears the linked account consent', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['marketing_consent_at' => now(), 'marketing_consent_ip' => '127.0.0.1'])->save();
    $subscriber = Subscriber::factory()->create(['email' => $user->email]);
    $subscriber->forceFill(['user_id' => $user->id])->save();
    $url = $subscriber->unsubscribeUrl();

    $this->post($url)->assertRedirect($url);
    $this->get($url)->assertSee(__('store.newsletter.unsubscribed_text'));

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Unsubscribed)
        ->and($subscriber->fresh()->unsubscribed_at)->not->toBeNull()
        ->and($user->fresh()->marketing_consent_at)->toBeNull();
});

it('rejects an unsigned unsubscribe link', function (): void {
    $subscriber = Subscriber::factory()->create();

    $this->get(route('newsletter.unsubscribe', ['token' => $subscriber->unsubscribe_token]))
        ->assertOk()
        ->assertSee(__('store.newsletter.invalid_link'));
});

it('supports RFC 8058 one-click unsubscribe by POST without a CSRF token', function (): void {
    $subscriber = Subscriber::factory()->create();

    $this->post($subscriber->unsubscribeUrl(), ['List-Unsubscribe' => 'One-Click'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('refuses one-click unsubscribe without a valid signature', function (): void {
    $subscriber = Subscriber::factory()->create();

    $this->post(route('newsletter.unsubscribe.one-click', ['token' => $subscriber->unsubscribe_token]))->assertForbidden();

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Subscribed);
});
