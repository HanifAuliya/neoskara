<?php

declare(strict_types=1);

use App\Livewire\Admin\Categories\Index as CategoryIndex;
use App\Livewire\Admin\Collections\Form as CollectionForm;
use App\Livewire\Admin\Collections\Index as CollectionIndex;
use App\Models\Category;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
});

it('creates top-level and sub categories', function (): void {
    Livewire::test(CategoryIndex::class)
        ->set('name', 'Atasan')
        ->assertSet('slug', 'atasan')
        ->call('save')
        ->assertHasNoErrors();

    $parent = Category::query()->where('slug', 'atasan')->firstOrFail();

    Livewire::test(CategoryIndex::class)
        ->set('name', 'Kemeja')
        ->set('parentId', (string) $parent->id)
        ->set('sortOrder', '2')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Kemeja');

    expect(Category::query()->where('slug', 'kemeja')->firstOrFail()->parent_id)->toBe($parent->id);
});

it('keeps categories two levels deep', function (): void {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    $other = Category::factory()->create();

    // Sub-kategori tidak bisa jadi induk.
    Livewire::test(CategoryIndex::class)
        ->set('name', 'Cucu')
        ->set('parentId', (string) $child->id)
        ->call('save')
        ->assertHasErrors(['parentId']);

    // Kategori yang punya sub tidak bisa jadi sub.
    Livewire::test(CategoryIndex::class)
        ->call('edit', $parent->id)
        ->set('parentId', (string) $other->id)
        ->call('save')
        ->assertHasErrors(['parentId']);
});

it('edits a category and rejects duplicate slugs', function (): void {
    $category = Category::factory()->create(['slug' => 'kaos']);
    Category::factory()->create(['slug' => 'celana']);

    Livewire::test(CategoryIndex::class)
        ->call('edit', $category->id)
        ->set('slug', 'celana')
        ->call('save')
        ->assertHasErrors(['slug'])
        ->set('slug', 'kaos-pria')
        ->set('name', 'Kaos Pria')
        ->call('save')
        ->assertHasNoErrors();

    expect($category->fresh()->slug)->toBe('kaos-pria');
});

it('refuses to delete categories that are still used', function (): void {
    $used = catalogCategory('kaos');
    catalogProduct(['category_id' => $used->id])->delete(); // produk terhapus pun tetap dihitung
    $parent = Category::factory()->create();
    Category::factory()->create(['parent_id' => $parent->id]);
    $empty = Category::factory()->create();

    Livewire::test(CategoryIndex::class)
        ->call('delete', $used->id)
        ->assertHasErrors(['delete'])
        ->call('delete', $parent->id)
        ->assertHasErrors(['delete'])
        ->call('delete', $empty->id)
        ->assertHasNoErrors();

    expect($used->fresh())->not->toBeNull()
        ->and($parent->fresh())->not->toBeNull()
        ->and($empty->fresh())->toBeNull();
});

it('creates a collection with a banner, alt text, and focus point', function (): void {
    Storage::fake('public');

    Livewire::test(CollectionForm::class)
        ->set('name', 'Momohana')
        ->assertSet('slug', 'momohana')
        ->set('banner', UploadedFile::fake()->image('banner.jpg', 2400, 1000))
        ->call('save')
        ->assertHasErrors(['bannerAlt'])
        ->set('bannerAlt', 'Model di kebun bunga')
        ->set('bannerFocus', '40% 30%')
        ->set('isFeatured', true)
        ->set('releasedAt', '2027-01-10T19:00')
        ->call('save')
        ->assertHasNoErrors();

    $collection = Collection::query()->where('slug', 'momohana')->firstOrFail();

    expect($collection->banner_path)->toStartWith('uploads/collections/')
        ->and($collection->banner_alt)->toBe('Model di kebun bunga')
        ->and($collection->banner_focus)->toBe('40% 30%')
        ->and($collection->is_featured)->toBeTrue()
        ->and($collection->released_at?->format('Y-m-d H:i'))->toBe('2027-01-10 19:00');
    Storage::disk('public')->assertExists($collection->banner_path);
});

it('replaces and removes a collection banner, deleting old files', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('uploads/collections/lama.jpg', 'x');
    $collection = Collection::factory()->create(['banner_path' => 'uploads/collections/lama.jpg', 'banner_alt' => 'Lama']);

    Livewire::test(CollectionForm::class, ['collection' => $collection])
        ->set('banner', UploadedFile::fake()->image('baru.png', 2000, 900))
        ->call('save')
        ->assertHasNoErrors();

    $newPath = $collection->fresh()->banner_path;
    Storage::disk('public')->assertMissing('uploads/collections/lama.jpg');
    Storage::disk('public')->assertExists($newPath);

    Livewire::test(CollectionForm::class, ['collection' => $collection->fresh()])
        ->set('removeBanner', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($collection->fresh()->banner_path)->toBeNull();
    Storage::disk('public')->assertMissing($newPath);
});

it('rejects non-image banners', function (): void {
    Storage::fake('public');

    Livewire::test(CollectionForm::class)
        ->set('name', 'Drop')
        ->set('banner', UploadedFile::fake()->create('banner.pdf', 50, 'application/pdf'))
        ->call('save')
        ->assertHasErrors(['banner']);
});

it('deletes a collection without deleting its products', function (): void {
    Storage::fake('public');
    $collection = Collection::factory()->create(['banner_path' => 'images/lookbook/bawaan.jpg']);
    $product = catalogProduct();
    $collection->products()->attach($product);

    Livewire::test(CollectionIndex::class)->call('delete', $collection->id);

    expect($collection->fresh())->toBeNull()
        ->and($product->fresh())->not->toBeNull();
});
