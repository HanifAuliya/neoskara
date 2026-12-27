<?php

declare(strict_types=1);

use App\Enums\SubscriberStatus;
use App\Livewire\Account\Dashboard;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('shows the account page to verified customers', function (): void {
    $user = User::factory()->create(['name' => 'Siti']);

    $this->actingAs($user)->get(route('account'))->assertOk()->assertSee('Halo, Siti');
});

it('updates the name', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(Dashboard::class)
        ->set('name', 'Nama Baru')
        ->call('saveProfile')
        ->assertHasNoErrors();

    expect($user->fresh()->name)->toBe('Nama Baru');
});

it('changes the password only with the current password', function (): void {
    $user = User::factory()->create(['password' => 'rahasia12345']);

    Livewire::actingAs($user)->test(Dashboard::class)
        ->set('current_password', 'salah-12345')
        ->set('password', 'passwordbaru123')
        ->set('password_confirmation', 'passwordbaru123')
        ->call('changePassword')
        ->assertHasErrors(['current_password']);

    Livewire::actingAs($user)->test(Dashboard::class)
        ->set('current_password', 'rahasia12345')
        ->set('password', 'passwordbaru123')
        ->set('password_confirmation', 'passwordbaru123')
        ->call('changePassword')
        ->assertHasNoErrors();

    expect(Hash::check('passwordbaru123', $user->fresh()->password))->toBeTrue();
});

it('toggles the marketing consent from the account page', function (): void {
    $user = User::factory()->create();

    $component = Livewire::actingAs($user)->test(Dashboard::class)->assertSet('marketing', false)->set('marketing', true);

    $subscriber = Subscriber::query()->sole();
    expect($subscriber->status)->toBe(SubscriberStatus::Subscribed)
        ->and($subscriber->user_id)->toBe($user->id)
        ->and($user->fresh()->marketing_consent_at)->not->toBeNull();

    $component->set('marketing', false);

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Unsubscribed)
        ->and($user->fresh()->marketing_consent_at)->toBeNull();
});

it('deletes the account and its list entry after confirming the password', function (): void {
    $user = User::factory()->create(['password' => 'rahasia12345']);
    Subscriber::factory()->create(['email' => $user->email])->forceFill(['user_id' => $user->id])->save();

    Livewire::actingAs($user)->test(Dashboard::class)
        ->set('delete_password', 'salah')
        ->call('deleteAccount')
        ->assertHasErrors(['delete_password']);
    expect($user->fresh())->not->toBeNull();

    Livewire::actingAs($user)->test(Dashboard::class)
        ->set('delete_password', 'rahasia12345')
        ->call('deleteAccount')
        ->assertRedirect(route('home'));

    expect(User::query()->find($user->id))->toBeNull()
        ->and(Subscriber::query()->count())->toBe(0);
    $this->assertGuest();
});

it('never deletes an admin account from the store', function (): void {
    $admin = User::factory()->admin()->create(['password' => 'rahasia12345']);

    Livewire::actingAs($admin)->test(Dashboard::class)
        ->set('delete_password', 'rahasia12345')
        ->call('deleteAccount')
        ->assertHasErrors(['delete_password' => __('store.account.admin_cannot_delete')]);

    expect($admin->fresh())->not->toBeNull();
});
