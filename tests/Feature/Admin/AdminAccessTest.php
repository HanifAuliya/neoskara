<?php

declare(strict_types=1);

use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\Categories\Index as CategoryIndex;
use App\Livewire\Admin\Collections\Form as CollectionForm;
use App\Livewire\Admin\Collections\Index as CollectionIndex;
use App\Livewire\Admin\Products\Form as ProductForm;
use App\Livewire\Admin\Products\Index as ProductIndex;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

dataset('admin pages', [
    'dasbor' => fn (): string => route('admin.dashboard'),
    'produk' => fn (): string => route('admin.products.index'),
    'produk baru' => fn (): string => route('admin.products.create'),
    'ubah produk' => fn (): string => route('admin.products.edit', catalogProduct()->id),
    'kategori' => fn (): string => route('admin.categories.index'),
    'koleksi' => fn (): string => route('admin.collections.index'),
    'koleksi baru' => fn (): string => route('admin.collections.create'),
]);

it('redirects guests to the admin login', function (string $url): void {
    $this->get($url)->assertRedirect(route('admin.login'));
})->with('admin pages');

it('forbids logged-in users who are not admin', function (string $url): void {
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with('admin pages');

it('lets admins open every admin page', function (string $url): void {
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
})->with('admin pages');

it('forbids non-admins from running admin components directly', function (string $component): void {
    Livewire::actingAs(User::factory()->create())->test($component)->assertForbidden();
})->with([ProductIndex::class, ProductForm::class, CategoryIndex::class, CollectionIndex::class, CollectionForm::class]);

it('rejects product actions once admin rights are revoked mid-session', function (): void {
    $product = catalogProduct();
    $admin = User::factory()->admin()->create();

    $component = Livewire::actingAs($admin)->test(ProductIndex::class);

    // Admin dicabut haknya di tengah sesi: aksi berikutnya harus ditolak.
    $admin->forceFill(['is_admin' => false])->save();
    $this->actingAs($admin->fresh());

    $component->call('delete', $product->id)->assertForbidden();
    expect($product->fresh()->trashed())->toBeFalse();
});

it('logs an admin in and regenerates the session', function (): void {
    $admin = User::factory()->admin()->create(['email' => 'admin@neoskara.test', 'password' => 'rahasia-panjang-123']);

    Livewire::test(Login::class)
        ->set('email', 'admin@neoskara.test')
        ->set('password', 'rahasia-panjang-123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

it('refuses non-admin accounts with the same message as a wrong password', function (): void {
    User::factory()->create(['email' => 'pembeli@neoskara.test', 'password' => 'rahasia-panjang-123']);

    Livewire::test(Login::class)
        ->set('email', 'pembeli@neoskara.test')
        ->set('password', 'rahasia-panjang-123')
        ->call('login')
        ->assertHasErrors(['email' => __('admin.auth.failed')]);

    $this->assertGuest();
});

it('rate limits admin login attempts', function (): void {
    RateLimiter::clear('admin-login:admin@neoskara.test|127.0.0.1');
    User::factory()->admin()->create(['email' => 'admin@neoskara.test', 'password' => 'rahasia-panjang-123']);

    $component = Livewire::test(Login::class)->set('email', 'admin@neoskara.test')->set('password', 'salah');

    foreach (range(1, 5) as $attempt) {
        $component->call('login')->assertHasErrors(['email' => __('admin.auth.failed')]);
    }

    // Password benar pun ditolak selama masih dikunci.
    $component->set('password', 'rahasia-panjang-123')->call('login');
    expect($component->errors()->first('email'))->toContain('Terlalu banyak percobaan');
    $this->assertGuest();
});

it('redirects a logged-in admin away from the login page', function (): void {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.login'))
        ->assertRedirect(route('admin.dashboard'));
});

it('logs out', function (): void {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin.login'));

    $this->assertGuest();
});

it('shows dashboard stats', function (): void {
    catalogProduct(['name' => 'Kaos Menipis'], [['M', 'hitam', 150000, 2], ['L', 'hitam', 150000, 0]]);
    Product::factory()->inactive()->create();

    $this->actingAs(User::factory()->admin()->create(['name' => 'Hanif']))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Halo, Hanif')
        ->assertSee('Kaos Menipis');
});

it('creates an admin from the console with a prompted password', function (): void {
    $this->artisan('neoskara:make-admin', ['--email' => 'hanif@neoskara.test', '--name' => 'Hanif'])
        ->expectsQuestion('Password (min. 12 karakter)', 'rahasia-panjang-123')
        ->expectsQuestion('Ulangi password', 'rahasia-panjang-123')
        ->assertSuccessful();

    $user = User::query()->where('email', 'hanif@neoskara.test')->firstOrFail();
    expect($user->is_admin)->toBeTrue()
        ->and(Hash::check('rahasia-panjang-123', $user->password))->toBeTrue();
});

it('promotes an existing account only after confirmation', function (): void {
    $user = User::factory()->create(['email' => 'lama@neoskara.test']);

    $this->artisan('neoskara:make-admin', ['--email' => 'lama@neoskara.test'])
        ->expectsConfirmation('Akun lama@neoskara.test sudah ada. Jadikan admin dan ganti password-nya?', 'no')
        ->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeFalse();
});
