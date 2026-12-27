<?php

declare(strict_types=1);

use App\Livewire\Admin\Products\Form;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

it('runs the app in WITA (Barabai)', function (): void {
    expect(config('app.timezone'))->toBe('Asia/Makassar')
        ->and(now()->getOffset())->toBe(8 * 3600);
});

it('reads publish times typed in the CMS as WITA', function (): void {
    // 11.30 UTC = 19.30 WITA.
    $this->travelTo(Carbon::parse('2027-01-10 11:30:00', 'UTC'));
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(Form::class)
        ->set('form.name', 'Kaos Jam Tujuh')
        ->set('form.category_id', catalogCategory('kaos')->id)
        ->set('form.description', 'Terbit jam 19.00 WITA.')
        ->set('form.base_price', '150000')
        ->set('form.is_active', true)
        ->set('form.published_at', '2027-01-10T19:00')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test(Form::class)
        ->set('form.name', 'Kaos Jam Delapan')
        ->set('form.category_id', catalogCategory('kaos')->id)
        ->set('form.description', 'Terbit jam 20.00 WITA.')
        ->set('form.base_price', '150000')
        ->set('form.is_active', true)
        ->set('form.published_at', '2027-01-10T20:00')
        ->call('save')
        ->assertHasNoErrors();

    $seven = Product::query()->where('slug', 'kaos-jam-tujuh')->firstOrFail();

    expect($seven->published_at?->utc()->format('Y-m-d H:i'))->toBe('2027-01-10 11:00')
        ->and(Product::query()->active()->pluck('slug')->all())->toBe(['kaos-jam-tujuh']);

    // Form menampilkan kembali jam yang sama seperti yang diketik.
    Livewire::test(Form::class, ['product' => $seven])->assertSet('form.published_at', '2027-01-10T19:00');
});
