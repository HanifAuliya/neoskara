<?php

declare(strict_types=1);

use App\Actions\Admin\TwoFactor\VerifyTwoFactorCode;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Auth\TwoFactorChallenge;
use App\Livewire\Admin\Security\TwoFactor;
use App\Models\User;
use App\Support\TwoFactor\RecoveryCodes;
use App\Support\TwoFactor\Totp;
use App\Support\TwoFactor\TwoFactorSession;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

const TEST_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

/** @param  list<string>  $recoveryCodes */
function adminWithTwoFactor(array $recoveryCodes = []): User
{
    $admin = User::factory()->admin()->create(['email' => 'admin@neoskara.test', 'password' => 'rahasia-panjang-123']);
    $admin->forceFill([
        'two_factor_secret' => TEST_SECRET,
        'two_factor_recovery_codes' => app(RecoveryCodes::class)->hashAll($recoveryCodes),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $admin;
}

function passwordStep(): void
{
    Livewire::test(Login::class)
        ->set('email', 'admin@neoskara.test')
        ->set('password', 'rahasia-panjang-123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.two-factor.challenge'));
}

function currentCode(string $secret = TEST_SECRET): string
{
    return app(Totp::class)->currentCode($secret);
}

beforeEach(function (): void {
    RateLimiter::clear('admin-2fa:1');
});

it('does not log in after the password alone when 2FA is on', function (): void {
    adminWithTwoFactor();

    passwordStep();

    $this->assertGuest();
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
});

it('logs in with the password and a valid authenticator code', function (): void {
    $admin = adminWithTwoFactor();
    passwordStep();

    Livewire::test(TwoFactorChallenge::class)
        ->set('code', currentCode())
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
    $this->get(route('admin.dashboard'))->assertOk();
});

it('rejects a wrong code and a code that was already used', function (): void {
    adminWithTwoFactor();
    passwordStep();

    Livewire::test(TwoFactorChallenge::class)->set('code', '000000')->call('verify')
        ->assertHasErrors(['code' => __('admin.two_factor.invalid')]);
    $this->assertGuest();

    $code = currentCode();
    Livewire::test(TwoFactorChallenge::class)->set('code', $code)->call('verify')->assertHasNoErrors();
    auth()->logout();

    passwordStep();
    Livewire::test(TwoFactorChallenge::class)->set('code', $code)->call('verify')
        ->assertHasErrors(['code' => __('admin.two_factor.invalid')]);
    $this->assertGuest();
});

it('throttles code guessing', function (): void {
    adminWithTwoFactor();
    passwordStep();

    foreach (range(1, VerifyTwoFactorCode::MAX_ATTEMPTS_PER_ACCOUNT) as $ignored) {
        Livewire::test(TwoFactorChallenge::class)->set('code', '000000')->call('verify');
    }

    Livewire::test(TwoFactorChallenge::class)->set('code', currentCode())->call('verify')
        ->assertHasErrors('code');
    $this->assertGuest();
});

it('accepts each recovery code once', function (): void {
    $admin = adminWithTwoFactor(['ABCD-EFGH-JKMN', 'PQRS-TUVW-XYZ2']);
    passwordStep();

    Livewire::test(TwoFactorChallenge::class)->set('code', 'abcd efgh jkmn')->call('verify')->assertHasNoErrors();
    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh()->recoveryCodesLeft())->toBe(1);

    auth()->logout();
    passwordStep();
    Livewire::test(TwoFactorChallenge::class)->set('code', 'ABCD-EFGH-JKMN')->call('verify')
        ->assertHasErrors(['code' => __('admin.two_factor.invalid')]);
    $this->assertGuest();
});

it('sends the challenge page back to login without a pending password step', function (): void {
    $this->get(route('admin.two-factor.challenge'))->assertRedirect(route('admin.login'));
});

it('expires the pending password step', function (): void {
    adminWithTwoFactor();
    passwordStep();

    $component = Livewire::test(TwoFactorChallenge::class);
    $this->travel(TwoFactorSession::PENDING_TTL_SECONDS + 1)->seconds();

    $component->set('code', currentCode())->call('verify')
        ->assertHasErrors(['code' => __('admin.two_factor.expired')]);
    $this->assertGuest();
    Livewire::test(TwoFactorChallenge::class)->assertRedirect(route('admin.login'));
});

it('lets an admin without 2FA log in but only reach the setup page', function (): void {
    $admin = User::factory()->admin()->create(['email' => 'admin@neoskara.test', 'password' => 'rahasia-panjang-123']);

    Livewire::test(Login::class)
        ->set('email', 'admin@neoskara.test')
        ->set('password', 'rahasia-panjang-123')
        ->call('login')
        ->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);

    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.security'));
    $this->get(route('admin.orders.index'))->assertRedirect(route('admin.security'));
    $this->get(route('admin.security'))->assertOk()->assertSee(__('admin.two_factor.setup_heading'));
});

it('sets up the authenticator, shows recovery codes once, and opens the CMS', function (): void {
    $admin = User::factory()->admin()->create();
    $this->actingAsWithoutTwoFactor($admin);

    $component = Livewire::test(TwoFactor::class)->assertSee(__('admin.two_factor.manual_key'));
    $secret = app(TwoFactorSession::class)->setupSecret();
    expect($secret)->toBeString();

    $component->set('setupCode', '111111')->call('confirm')->assertHasErrors('setupCode');
    expect($admin->fresh()->hasTwoFactorEnabled())->toBeFalse();

    $component->set('setupCode', currentCode($secret))->call('confirm')->assertHasNoErrors();

    $admin->refresh();
    expect($admin->hasTwoFactorEnabled())->toBeTrue()
        ->and($admin->two_factor_secret)->toBe($secret)
        ->and($admin->recoveryCodesLeft())->toBe(RecoveryCodes::COUNT)
        ->and($component->get('recoveryCodes'))->toHaveCount(RecoveryCodes::COUNT)
        ->and(app(TwoFactorSession::class)->setupSecret())->toBeNull();

    // Tersimpan terenkripsi, bukan teks polos.
    $raw = DB::table('users')->where('id', $admin->id)->first();
    expect($raw->two_factor_secret)->not->toContain($secret)
        ->and($raw->two_factor_recovery_codes)->not->toContain($component->get('recoveryCodes')[0]);

    $this->get(route('admin.dashboard'))->assertOk();
});

it('logs out a session that never passed 2FA once 2FA is on', function (): void {
    $admin = adminWithTwoFactor();
    $this->actingAsWithoutTwoFactor($admin);

    $this->get(route('admin.products.index'))->assertRedirect(route('admin.login'));
    $this->assertGuest();
});

it('regenerates recovery codes only with a valid code', function (): void {
    $admin = adminWithTwoFactor(['ABCD-EFGH-JKMN']);
    $this->actingAs($admin);

    Livewire::test(TwoFactor::class)
        ->set('code', '000000')->call('regenerate')->assertHasErrors('code')
        ->set('code', currentCode())->call('regenerate')->assertHasNoErrors()
        ->assertCount('recoveryCodes', RecoveryCodes::COUNT);

    expect(app(RecoveryCodes::class)->consume($admin->fresh()->two_factor_recovery_codes, 'ABCD-EFGH-JKMN'))->toBeNull();
});

it('moves 2FA to a new phone after proving the old one', function (): void {
    $admin = adminWithTwoFactor(['ABCD-EFGH-JKMN']);
    $this->actingAs($admin);

    $component = Livewire::test(TwoFactor::class)
        ->call('startChange')->assertHasErrors('code')
        ->set('code', 'ABCD-EFGH-JKMN')->call('startChange')->assertHasNoErrors()
        ->assertSet('changing', true)
        ->assertSee(__('admin.two_factor.change_heading'));

    $newSecret = app(TwoFactorSession::class)->setupSecret();
    expect($newSecret)->not->toBe(TEST_SECRET);

    $component->set('setupCode', currentCode($newSecret))->call('confirm')->assertHasNoErrors()->assertSet('changing', false);

    expect($admin->fresh()->two_factor_secret)->toBe($newSecret);
    $this->get(route('admin.dashboard'))->assertOk();
});

it('resets 2FA from the console', function (): void {
    $admin = adminWithTwoFactor();

    $this->artisan('neoskara:admin-2fa-reset', ['email' => 'admin@neoskara.test', '--force' => true])->assertSuccessful();

    expect($admin->fresh()->hasTwoFactorEnabled())->toBeFalse()
        ->and($admin->fresh()->two_factor_secret)->toBeNull();

    $this->artisan('neoskara:admin-2fa-reset', ['email' => 'bukan@admin.test', '--force' => true])->assertFailed();
});

it('blocks the setup page for non-admins', function (): void {
    $this->actingAs(User::factory()->create())->get(route('admin.security'))->assertForbidden();
});
