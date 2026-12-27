<?php

declare(strict_types=1);

use App\Livewire\Admin\Products\Form;
use App\Livewire\Admin\Products\Index;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->admin()->create());
    $this->category = catalogCategory('kaos');
    $this->black = Color::factory()->create(['name' => 'Hitam', 'slug' => 'hitam']);
    $this->white = Color::factory()->create(['name' => 'Putih', 'slug' => 'putih']);
    $this->m = Size::factory()->create(['code' => 'M', 'sort_order' => 2]);
    $this->l = Size::factory()->create(['code' => 'L', 'sort_order' => 3]);
});

function filledProductForm(): Testable
{
    return Livewire::test(Form::class)
        ->set('form.name', 'Kaos Uji Coba')
        ->set('form.category_id', test()->category->id)
        ->set('form.description', 'Kaos untuk pengujian.')
        ->set('form.base_price', '165000')
        ->set('form.is_active', true);
}

it('creates a product with generated variants and redirects to edit', function (): void {
    $collection = Collection::factory()->create();

    filledProductForm()
        ->assertSet('form.slug', 'kaos-uji-coba')
        ->set('form.badge', 'Baru')
        ->set('form.collection_ids', [$collection->id])
        ->set('generateColorIds', [$this->black->id, $this->white->id])
        ->set('generateSizeIds', [$this->m->id, $this->l->id])
        ->call('generateVariants')
        ->assertCount('form.variants', 4)
        ->set('form.variants.0.stock', '7')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.products.edit', Product::query()->where('slug', 'kaos-uji-coba')->value('id')));

    $product = Product::query()->with(['variants', 'collections'])->where('slug', 'kaos-uji-coba')->firstOrFail();

    expect($product->is_active)->toBeTrue()
        ->and($product->published_at)->not->toBeNull()
        ->and($product->badge)->toBe('Baru')
        ->and($product->collections->modelKeys())->toBe([$collection->id])
        ->and($product->variants)->toHaveCount(4)
        ->and($product->variants->pluck('price')->unique()->all())->toBe([165000])
        ->and($product->variants->firstWhere('sku', 'NSK-KAOS-UJI-COBA-HITAM-M')?->stock)->toBe(7);

    $this->get(route('products.show', $product->slug))->assertOk()->assertSee('Kaos Uji Coba');
});

it('stores money as integer rupiah', function (): void {
    filledProductForm()
        ->call('addVariant')
        ->set('form.variants.0.color_id', $this->black->id)
        ->set('form.variants.0.size_id', $this->m->id)
        ->set('form.variants.0.sku', 'nsk-uji-m')
        ->set('form.variants.0.price', '149000')
        ->set('form.variants.0.compare_at_price', '199000')
        ->call('save')
        ->assertHasNoErrors();

    $variant = ProductVariant::query()->firstOrFail();
    $raw = DB::table('product_variants')->where('id', $variant->id)->first();

    expect($variant->price)->toBe(149000)
        ->and($variant->compare_at_price)->toBe(199000)
        ->and($variant->sku)->toBe('NSK-UJI-M')
        ->and((string) $raw->price)->toBe('149000');
});

it('rejects prices that are not whole rupiah', function (mixed $price): void {
    filledProductForm()
        ->set('form.base_price', $price)
        ->call('addVariant')
        ->set('form.variants.0.color_id', $this->black->id)
        ->set('form.variants.0.size_id', $this->m->id)
        ->set('form.variants.0.sku', 'NSK-UJI-M')
        ->set('form.variants.0.price', $price)
        ->call('save')
        ->assertHasErrors(['form.base_price', 'form.variants.0.price']);

    expect(Product::query()->count())->toBe(0);
})->with([
    'desimal' => '150000.50',
    'koma' => '150,000',
    'huruf' => 'seratus ribu',
    'negatif' => '-1000',
    'terlalu besar' => '1000000000',
]);

it('requires the compare-at price to be above the selling price', function (): void {
    filledProductForm()
        ->call('addVariant')
        ->set('form.variants.0.color_id', $this->black->id)
        ->set('form.variants.0.size_id', $this->m->id)
        ->set('form.variants.0.sku', 'NSK-UJI-M')
        ->set('form.variants.0.price', '150000')
        ->set('form.variants.0.compare_at_price', '150000')
        ->call('save')
        ->assertHasErrors(['form.variants.0.compare_at_price']);
});

it('rejects duplicate color × size combinations and SKUs used by other products', function (): void {
    catalogProduct([], [['M', 'hitam', 150000, 1]]);
    $takenSku = ProductVariant::query()->value('sku');

    filledProductForm()
        ->call('addVariant')
        ->call('addVariant')
        ->set('form.variants.0.color_id', $this->black->id)
        ->set('form.variants.0.size_id', $this->m->id)
        ->set('form.variants.0.sku', $takenSku)
        ->set('form.variants.0.price', '150000')
        ->set('form.variants.1.color_id', $this->black->id)
        ->set('form.variants.1.size_id', $this->m->id)
        ->set('form.variants.1.sku', 'NSK-LAIN')
        ->set('form.variants.1.price', '150000')
        ->call('save')
        ->assertHasErrors(['form.variants', 'form.variants.0.sku']);
});

it('validates required fields and slug format', function (): void {
    Livewire::test(Form::class)
        ->set('form.slug', 'Bukan Slug!')
        ->call('save')
        ->assertHasErrors(['form.name', 'form.category_id', 'form.description', 'form.base_price', 'form.slug']);
});

it('updates variants: edits price & stock, soft deletes removed rows, restores re-added combos', function (): void {
    $product = catalogProduct(['slug' => 'kaos-lama'], [['M', 'hitam', 150000, 5], ['L', 'hitam', 150000, 3]]);
    [$medium, $large] = $product->variants()->orderBy('id')->get()->all();

    $component = Livewire::test(Form::class, ['product' => $product]);
    $index = collect($component->get('form.variants'))->search(fn (array $row): bool => $row['id'] === $medium->id);
    $removeIndex = collect($component->get('form.variants'))->search(fn (array $row): bool => $row['id'] === $large->id);

    $component
        ->set("form.variants.{$index}.price", '175000')
        ->set("form.variants.{$index}.stock", '12')
        ->call('removeVariant', $removeIndex)
        ->call('save')
        ->assertHasNoErrors();

    expect($medium->fresh()->price)->toBe(175000)
        ->and($medium->fresh()->stock)->toBe(12)
        ->and($large->fresh()->trashed())->toBeTrue();

    // Tambah lagi kombinasi L hitam: varian lama dipulihkan, bukan dibuat baru.
    Livewire::test(Form::class, ['product' => $product->fresh()])
        ->call('addVariant')
        ->set('form.variants.1.color_id', $large->color_id)
        ->set('form.variants.1.size_id', $large->size_id)
        ->set('form.variants.1.sku', $large->sku)
        ->set('form.variants.1.price', '160000')
        ->call('save')
        ->assertHasNoErrors();

    expect($large->fresh()->trashed())->toBeFalse()
        ->and($large->fresh()->price)->toBe(160000)
        ->and(ProductVariant::withTrashed()->where('product_id', $product->id)->count())->toBe(2);
});

it('can swap SKUs between variants of the same product', function (): void {
    $product = catalogProduct([], [['M', 'hitam', 150000, 5], ['L', 'hitam', 150000, 3]]);
    $component = Livewire::test(Form::class, ['product' => $product]);
    [$first, $second] = $component->get('form.variants');

    $component
        ->set('form.variants.0.sku', $second['sku'])
        ->set('form.variants.1.sku', $first['sku'])
        ->call('save')
        ->assertHasNoErrors();

    expect(ProductVariant::query()->find($first['id'])->sku)->toBe(strtoupper($second['sku']))
        ->and(ProductVariant::query()->find($second['id'])->sku)->toBe(strtoupper($first['sku']));
});

it('ignores color or size changes sent for existing variants', function (): void {
    $product = catalogProduct([], [['M', 'hitam', 150000, 5]]);
    $variant = $product->variants()->firstOrFail();

    Livewire::test(Form::class, ['product' => $product])
        ->set('form.variants.0.color_id', $this->white->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($variant->fresh()->color_id)->toBe($variant->color_id);
});

it('adds a new color from the product form', function (): void {
    Livewire::test(Form::class)
        ->set('newColorName', 'Hijau Army')
        ->assertSet('newColorSlug', 'hijau-army')
        ->set('newColorHex', '#4B5320')
        ->call('addColor')
        ->assertHasNoErrors()
        ->assertDispatched('color-added');

    $color = Color::query()->where('slug', 'hijau-army')->firstOrFail();
    expect($color->hex_code)->toBe('#4b5320');

    Livewire::test(Form::class)
        ->set('newColorName', 'Hitam')
        ->set('newColorHex', 'merah')
        ->call('addColor')
        ->assertHasErrors(['newColorSlug', 'newColorHex']);
});

it('saves a per-product size chart that overrides the category chart', function (): void {
    $product = catalogProduct(['category_id' => $this->category->id], [['M', 'hitam', 150000, 5]]);
    $this->category->sizeCharts()->create(['size_id' => $this->m->id, 'chest_cm' => 50]);

    $component = Livewire::test(Form::class, ['product' => $product]);
    $row = collect($component->get('form.size_chart'))->search(fn (array $r): bool => $r['size_id'] === $this->m->id);

    $component
        ->set('form.custom_size_chart', true)
        ->set("form.size_chart.{$row}.chest_cm", '57')
        ->set("form.size_chart.{$row}.length_cm", '72')
        ->call('save')
        ->assertHasNoErrors();

    expect($product->sizeCharts()->count())->toBe(1)
        ->and($product->sizeCharts()->first()?->chest_cm)->toBe(57);

    $this->get(route('products.show', $product->slug))->assertSee('57')->assertDontSee('>50<', false);

    // Matikan size chart khusus: kembali ke size chart kategori.
    Livewire::test(Form::class, ['product' => $product->fresh()])
        ->assertSet('form.custom_size_chart', true)
        ->set('form.custom_size_chart', false)
        ->call('save');

    expect($product->sizeCharts()->count())->toBe(0);
});

it('lists, searches, and filters products in the admin', function (): void {
    catalogProduct(['name' => 'Kaos Hutan'], [['M', 'hitam', 150000, 5]]);
    catalogProduct(['name' => 'Hoodie Malam', 'is_active' => false], [['L', 'hitam', 300000, 1]]);
    $sku = ProductVariant::query()->whereHas('product', fn ($q) => $q->where('name', 'Hoodie Malam'))->value('sku');

    Livewire::test(Index::class)
        ->assertSee('Kaos Hutan')
        ->assertSee('Hoodie Malam')
        ->set('search', 'hutan')
        ->assertSee('Kaos Hutan')
        ->assertDontSee('Hoodie Malam')
        ->set('search', $sku)
        ->assertSee('Hoodie Malam')
        ->set('search', '')
        ->set('status', 'nonaktif')
        ->assertSee('Hoodie Malam')
        ->assertDontSee('Kaos Hutan');
});

it('deactivates, deletes, and restores products', function (): void {
    $product = catalogProduct(['name' => 'Kaos Hapus']);

    $component = Livewire::test(Index::class)->call('toggleActive', $product->id);
    expect($product->fresh()->is_active)->toBeFalse();
    $this->get(route('products.show', $product->slug))->assertNotFound();

    $component->call('toggleActive', $product->id);
    expect($product->fresh()->is_active)->toBeTrue();

    $component->call('delete', $product->id)->assertDontSee('Kaos Hapus');
    expect($product->fresh()->trashed())->toBeTrue();
    $this->get(route('products.show', $product->slug))->assertNotFound();

    $component->set('status', 'terhapus')->assertSee('Kaos Hapus')->call('restore', $product->id);
    expect($product->fresh()->trashed())->toBeFalse();
});

it('can schedule a product for later', function (): void {
    filledProductForm()
        ->set('form.published_at', now()->addWeek()->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::query()->firstOrFail();
    expect($product->published_at?->isFuture())->toBeTrue();
    $this->get(route('products.show', $product->slug))->assertNotFound();
});
