<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Products;

use App\Actions\Admin\Colors\CreateColor;
use App\Actions\Admin\Products\DeleteProductImage;
use App\Actions\Admin\Products\SaveProduct;
use App\Actions\Admin\Products\StoreProductImages;
use App\Livewire\Admin\Forms\ProductForm;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Tambah & ubah produk. Foto baru bisa diunggah setelah produk tersimpan (butuh id untuk folder foto).
 */
#[Layout('layouts.admin')]
class Form extends Component
{
    use WithFileUploads;

    public const int MAX_PHOTO_KB = 5 * 1024;

    public const int MAX_PHOTOS_PER_UPLOAD = 10;

    public ProductForm $form;

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    public string $photoColorId = '';

    /** @var list<int|string> */
    public array $generateColorIds = [];

    /** @var list<int|string> */
    public array $generateSizeIds = [];

    public string $newColorName = '';

    public string $newColorSlug = '';

    public string $newColorHex = '#111111';

    public function mount(?Product $product = null): void
    {
        if ($product?->exists) {
            $this->authorize('update', $product);
            $this->form->setProduct($product);
        } else {
            $this->authorize('create', Product::class);
            $this->form->setProduct(null);
        }
    }

    public function updatedFormName(): void
    {
        $this->form->fillSlugFromName();
    }

    public function updatedNewColorName(): void
    {
        $this->newColorSlug = Str::slug($this->newColorName);
    }

    public function save(SaveProduct $saveProduct): void
    {
        $this->authorizeSave();
        $isNew = $this->form->product === null;

        $product = $this->form->store($saveProduct);

        session()->flash('status', __($isNew ? 'admin.products.created' : 'admin.products.updated', ['name' => $product->name]));

        if ($isNew) {
            $this->redirectRoute('admin.products.edit', ['product' => $product->id]);
        }
    }

    public function addVariant(): void
    {
        $this->form->variants[] = $this->variantRow(null, null);
    }

    public function removeVariant(int $index): void
    {
        unset($this->form->variants[$index]);
        $this->form->variants = array_values($this->form->variants);
    }

    /** Tambah baris untuk setiap kombinasi warna × ukuran terpilih yang belum ada. */
    public function generateVariants(): void
    {
        $this->validate([
            'generateColorIds' => ['required', 'array', 'min:1'],
            'generateColorIds.*' => ['integer', Rule::exists('colors', 'id')],
            'generateSizeIds' => ['required', 'array', 'min:1'],
            'generateSizeIds.*' => ['integer', Rule::exists('sizes', 'id')],
        ], attributes: [
            'generateColorIds' => __('admin.products.variants.color'),
            'generateSizeIds' => __('admin.products.variants.size'),
        ]);

        $existing = collect($this->form->variants)->map(fn (array $row): string => $row['color_id'].'-'.$row['size_id']);

        foreach (Color::query()->whereKey($this->generateColorIds)->ordered()->get() as $color) {
            foreach (Size::query()->whereKey($this->generateSizeIds)->ordered()->get() as $size) {
                if (! $existing->contains($color->id.'-'.$size->id)) {
                    $this->form->variants[] = $this->variantRow($color, $size);
                }
            }
        }

        $this->reset('generateColorIds', 'generateSizeIds');
    }

    public function addColor(CreateColor $createColor): void
    {
        $this->authorize('create', Color::class);

        $this->validate([
            'newColorName' => ['required', 'string', 'max:50'],
            'newColorSlug' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('colors', 'slug')],
            'newColorHex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], attributes: [
            'newColorName' => __('admin.colors.name'),
            'newColorSlug' => __('admin.fields.slug'),
            'newColorHex' => __('admin.colors.hex'),
        ]);

        $color = $createColor->handle($this->newColorName, $this->newColorSlug, $this->newColorHex);
        $this->generateColorIds[] = $color->id;

        $this->reset('newColorName', 'newColorSlug', 'newColorHex');
        $this->dispatch('color-added');
    }

    public function uploadPhotos(StoreProductImages $storeImages): void
    {
        $product = $this->form->product;
        abort_if($product === null, 404);
        $this->authorize('update', $product);

        $this->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHOTOS_PER_UPLOAD],
            'photos.*' => [File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(self::MAX_PHOTO_KB)->dimensions(Rule::dimensions()->maxWidth(8000)->maxHeight(8000))],
            'photoColorId' => ['nullable', 'integer', Rule::exists('colors', 'id')],
        ], attributes: [
            'photos' => __('admin.images.photos'),
            'photos.*' => __('admin.images.photo'),
        ]);

        /** @var list<UploadedFile> $files */
        $files = array_values($this->photos);
        $images = $storeImages->handle($product, $files, $this->photoColorId === '' ? null : (int) $this->photoColorId);

        foreach ($images as $image) {
            $this->form->images[] = $this->form->imageRow($image);
        }

        $this->reset('photos');
    }

    public function deleteImage(int $index, DeleteProductImage $deleteImage): void
    {
        $product = $this->form->product;
        abort_if($product === null, 404);
        $this->authorize('update', $product);

        $id = $this->form->images[$index]['id'] ?? null;
        $image = $product->images()->whereKey($id)->first();
        if ($image !== null) {
            $deleteImage->handle($image);
        }

        unset($this->form->images[$index]);
        $this->form->images = array_values($this->form->images);
    }

    /** Geser foto satu langkah di antara foto dengan warna yang sama. */
    public function moveImage(int $index, int $direction): void
    {
        $images = $this->form->images;
        if (! isset($images[$index])) {
            return;
        }

        $color = (string) $images[$index]['color_id'];
        $step = $direction < 0 ? -1 : 1;

        for ($target = $index + $step; isset($images[$target]); $target += $step) {
            if ((string) $images[$target]['color_id'] === $color) {
                [$images[$index], $images[$target]] = [$images[$target], $images[$index]];
                $this->form->images = $images;

                return;
            }
        }
    }

    public function render(): View
    {
        $colors = Color::query()->ordered()->get();

        return view('livewire.admin.products.form', [
            'categories' => Category::query()->with('children')->topLevel()->ordered()->get(),
            'collections' => Collection::query()->orderBy('name')->get(),
            'colors' => $colors,
            'colorsById' => $colors->keyBy('id'),
            'sizes' => Size::query()->ordered()->get(),
            'sizesById' => Size::query()->get()->keyBy('id'),
            'maxPhotoKb' => self::MAX_PHOTO_KB,
        ])->title($this->form->product === null ? __('admin.products.create') : __('admin.products.edit', ['name' => $this->form->product->name]));
    }

    private function authorizeSave(): void
    {
        $product = $this->form->product;
        $product === null ? $this->authorize('create', Product::class) : $this->authorize('update', $product);
    }

    /**
     * @return array{id: null, color_id: int|null, size_id: int|null, sku: string, price: int|string|null, compare_at_price: null, stock: int, weight_grams: int}
     */
    private function variantRow(?Color $color, ?Size $size): array
    {
        $sku = $color !== null && $size !== null
            ? Str::upper(Str::limit('NSK-'.($this->form->slug !== '' ? $this->form->slug : 'produk'), 40, '').'-'.$color->slug.'-'.$size->code)
            : '';

        $previous = end($this->form->variants);

        return [
            'id' => null,
            'color_id' => $color?->id,
            'size_id' => $size?->id,
            'sku' => $sku,
            'price' => $this->form->base_price,
            'compare_at_price' => null,
            'stock' => 0,
            'weight_grams' => $previous !== false ? (int) $previous['weight_grams'] : 250,
        ];
    }
}
