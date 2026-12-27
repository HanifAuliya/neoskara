<?php

declare(strict_types=1);

use App\Livewire\Account\ForgotPassword;
use App\Livewire\Account\Login;
use App\Livewire\Account\ResetPassword;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

it('logs a customer in and regenerates the session', function (): void {
    $user = User::factory()->create(['email' => 'pembeli@contoh.test', 'password' => 'rahasia12345']);

    Livewire::test(Login::class)
        ->set('email', 'pembeli@contoh.test')
        ->set('password', 'rahasia12345')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('account'));

    $this->assertAuthenticatedAs($user);
});

it('refuses a wrong password', function (): void {
    User::factory()->create(['email' => 'pembeli@contoh.test', 'password' => 'rahasia12345']);

    Livewire::test(Login::class)
        ->set('email', 'pembeli@contoh.test')
        ->set('password', 'salah-sekali-1')
        ->call('login')
        ->assertHasErrors(['email' => __('store.auth.failed')]);

    $this->assertGuest();
});

it('throttles customer login attempts', function (): void {
    User::factory()->create(['email' => 'pembeli@contoh.test', 'password' => 'rahasia12345']);

    $component = Livewire::test(Login::class)->set('email', 'pembeli@contoh.test')->set('password', 'salah');
    foreach (range(1, 5) as $attempt) {
        $component->call('login')->assertHasErrors(['email' => __('store.auth.failed')]);
    }

    $component->set('password', 'rahasia12345')->call('login');
    expect($component->errors()->first('email'))->toContain('Terlalu banyak percobaan');
    $this->assertGuest();
});

it('does not let admins log in through the store login', function (): void {
    User::factory()->admin()->create(['email' => 'admin@contoh.test', 'password' => 'rahasia-panjang-123']);

    Livewire::test(Login::class)
        ->set('email', 'admin@contoh.test')
        ->set('password', 'rahasia-panjang-123')
        ->call('login')
        ->assertHasErrors(['email' => __('store.auth.failed')]);

    $this->assertGuest();
});

it('keeps logged-in customers out of the admin CMS', function (string $route): void {
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
})->with(['admin.dashboard', 'admin.customers.index', 'admin.subscribers.index', 'admin.campaigns.index', 'admin.subscribers.export']);

it('sends guests to the right login page', function (): void {
    $this->get(route('account'))->assertRedirect(route('login'));
    $this->get(route('admin.customers.index'))->assertRedirect(route('admin.login'));
});

it('sends logged-in customers away from the guest pages', function (): void {
    $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('account'));
});

it('logs out', function (): void {
    $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
});

it('shows a login link in the navbar for guests and an account link once logged in', function (): void {
    $this->get(route('home'))->assertSee(route('login'), false);
    $this->actingAs(User::factory()->create())->get(route('home'))->assertSee(route('account'), false);
});

it('sends a reset link to customers but never to admins, with the same message', function (): void {
    Notification::fake();
    $customer = User::factory()->create(['email' => 'pembeli@contoh.test']);
    $admin = User::factory()->admin()->create(['email' => 'admin@contoh.test']);

    foreach (['pembeli@contoh.test', 'admin@contoh.test', 'tidak-ada@contoh.test'] as $email) {
        Livewire::test(ForgotPassword::class)->set('email', $email)->call('send')->assertHasNoErrors()->assertSet('sent', true);
    }

    Notification::assertSentTo($customer, ResetPasswordNotification::class);
    Notification::assertNotSentTo($admin, ResetPasswordNotification::class);
});

it('resets the password with a valid token and does not log in automatically', function (): void {
    $user = User::factory()->create(['email' => 'pembeli@contoh.test']);
    $token = Password::broker()->createToken($user);

    Livewire::withQueryParams(['email' => 'pembeli@contoh.test'])
        ->test(ResetPassword::class, ['token' => $token])
        ->assertSet('email', 'pembeli@contoh.test')
        ->set('password', 'passwordbaru123')
        ->set('password_confirmation', 'passwordbaru123')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('passwordbaru123', $user->fresh()->password))->toBeTrue();
    $this->assertGuest();
});

it('rejects an invalid reset token', function (): void {
    $user = User::factory()->create(['email' => 'pembeli@contoh.test']);

    Livewire::test(ResetPassword::class, ['token' => 'token-palsu'])
        ->set('email', 'pembeli@contoh.test')
        ->set('password', 'passwordbaru123')
        ->set('password_confirmation', 'passwordbaru123')
        ->call('resetPassword')
        ->assertHasErrors(['email' => __('store.auth.reset_invalid')]);

    expect(Hash::check('passwordbaru123', $user->fresh()->password))->toBeFalse();
});

it('renders the account pages', function (string $route): void {
    $this->get(route($route))->assertOk();
})->with(['register', 'login', 'password.request']);
