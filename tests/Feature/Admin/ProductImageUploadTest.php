<?php

declare(strict_types=1);

use App\Livewire\Admin\Products\Form;
use App\Models\Color;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());
    $this->product = catalogProduct(['name' => 'Kaos Foto'], [['M', 'hitam', 150000, 5]]);
    $this->black = Color::query()->where('slug', 'hitam')->firstOrFail();
});

it('uploads photos for a color to the public disk', function (): void {
    Livewire::test(Form::class, ['product' => $this->product])
        ->set('photoColorId', (string) $this->black->id)
        ->set('photos', [UploadedFile::fake()->image('depan.jpg', 1200, 1600), UploadedFile::fake()->image('belakang.webp', 1200, 1600)])
        ->call('uploadPhotos')
        ->assertHasNoErrors()
        ->assertCount('form.images', 2)
        ->assertSet('photos', []);

    $images = $this->product->images()->get();
    expect($images)->toHaveCount(2)
        ->and($images->pluck('color_id')->unique()->all())->toBe([$this->black->id])
        ->and($images->first()->alt)->toBe('Kaos Foto')
        ->and($images->first()->path)->toStartWith('uploads/products/'.$this->product->id.'/')
        ->and($images->first()->url())->toContain('/storage/uploads/products/');

    Storage::disk('public')->assertExists($images->pluck('path')->all());
});

it('rejects files that are not allowed images', function (UploadedFile $file): void {
    Livewire::test(Form::class, ['product' => $this->product])
        ->set('photos', [$file])
        ->call('uploadPhotos')
        ->assertHasErrors(['photos.0']);

    expect(ProductImage::query()->count())->toBe(0);
})->with([
    'pdf' => fn (): UploadedFile => UploadedFile::fake()->create('katalog.pdf', 100, 'application/pdf'),
    'svg' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'gif' => fn (): UploadedFile => UploadedFile::fake()->image('animasi.gif'),
    'terlalu besar' => fn (): UploadedFile => UploadedFile::fake()->image('besar.jpg')->size(6 * 1024),
    'php disamarkan' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;'),
]);

it('limits how many photos can be uploaded at once', function (): void {
    $files = array_map(fn (int $i): UploadedFile => UploadedFile::fake()->image("foto-{$i}.jpg"), range(1, Form::MAX_PHOTOS_PER_UPLOAD + 1));

    Livewire::test(Form::class, ['product' => $this->product])
        ->set('photos', $files)
        ->call('uploadPhotos')
        ->assertHasErrors(['photos']);
});

it('cannot upload before the product exists', function (): void {
    Livewire::test(Form::class)
        ->set('photos', [UploadedFile::fake()->image('depan.jpg')])
        ->call('uploadPhotos')
        ->assertNotFound();
});

it('saves alt text, focus point, color, and order of photos', function (): void {
    $first = ProductImage::factory()->for($this->product)->create(['sort_order' => 0, 'color_id' => $this->black->id]);
    $second = ProductImage::factory()->for($this->product)->create(['sort_order' => 1, 'color_id' => $this->black->id]);

    Livewire::test(Form::class, ['product' => $this->product])
        ->call('moveImage', 1, -1)
        ->set('form.images.0.alt', 'Tampak belakang')
        ->set('form.images.0.focus', '30% 70%')
        ->set('form.images.1.color_id', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($second->fresh()->sort_order)->toBe(0)
        ->and($second->fresh()->alt)->toBe('Tampak belakang')
        ->and($second->fresh()->focus)->toBe('30% 70%')
        ->and($first->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->color_id)->toBeNull();
});

it('rejects focus values that are not "X% Y%"', function (string $focus): void {
    ProductImage::factory()->for($this->product)->create();

    Livewire::test(Form::class, ['product' => $this->product])
        ->set('form.images.0.focus', $focus)
        ->call('save')
        ->assertHasErrors(['form.images.0.focus']);
})->with(['50%', 'left top', '50% 50%; background:red', '1000% 0%']);

it('deletes a photo together with its uploaded file', function (): void {
    Storage::disk('public')->put('uploads/products/'.$this->product->id.'/a.jpg', 'x');
    $image = ProductImage::factory()->for($this->product)->create(['path' => 'uploads/products/'.$this->product->id.'/a.jpg']);
    $seeded = ProductImage::factory()->for($this->product)->create(['path' => 'images/products/kaos.jpg', 'sort_order' => 1]);

    Livewire::test(Form::class, ['product' => $this->product])
        ->call('deleteImage', 0)
        ->assertCount('form.images', 1);

    expect($image->fresh())->toBeNull()
        ->and($seeded->fresh())->not->toBeNull();
    Storage::disk('public')->assertMissing('uploads/products/'.$this->product->id.'/a.jpg');
});

it('does not touch photos of other products', function (): void {
    $other = catalogProduct();
    $foreign = ProductImage::factory()->for($other)->create(['alt' => 'Asli']);

    Livewire::test(Form::class, ['product' => $this->product])
        ->set('form.images', [['id' => $foreign->id, 'color_id' => null, 'alt' => 'Diubah', 'focus' => '10% 10%', 'url' => '']])
        ->call('save')
        ->assertHasNoErrors();

    expect($foreign->fresh()->alt)->toBe('Asli');
});
