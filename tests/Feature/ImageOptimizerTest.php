<?php

declare(strict_types=1);

use App\Support\ImageOptimizer;
use App\Support\PublicImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake(PublicImage::DISK);
});

it('shrinks large uploads to webp and adds a small version', function (): void {
    $path = ImageOptimizer::store(UploadedFile::fake()->image('foto.jpg', 3000, 2000), 'uploads/test');

    expect($path)->toStartWith('uploads/test/')->toEndWith('.webp');

    $disk = Storage::disk(PublicImage::DISK);
    expect(getimagesize($disk->path($path))[0])->toBe(ImageOptimizer::MAX_WIDTH)
        ->and(getimagesize($disk->path(ImageOptimizer::smallPath($path)))[0])->toBe(ImageOptimizer::SMALL_WIDTH)
        ->and(PublicImage::srcset($path))->toContain('-640.webp 640w')->toContain(ImageOptimizer::MAX_WIDTH.'w');

    PublicImage::delete($path);

    $disk->assertMissing($path);
    $disk->assertMissing(ImageOptimizer::smallPath($path));
});

it('keeps small photos as they are without a small version', function (): void {
    $path = ImageOptimizer::store(UploadedFile::fake()->image('kecil.png', 400, 300), 'uploads/test');

    expect(getimagesize(Storage::disk(PublicImage::DISK)->path($path))[0])->toBe(400)
        ->and(PublicImage::srcset($path))->toBeNull();
});

it('stores email photos as jpeg', function (): void {
    $path = ImageOptimizer::store(UploadedFile::fake()->image('hero.png', 1000, 600), 'uploads/campaigns', 'jpg');

    expect($path)->toEndWith('.jpg');
});

it('falls back to the original file when it cannot be read as an image', function (): void {
    $path = ImageOptimizer::store(UploadedFile::fake()->create('rusak.jpg', 10, 'image/jpeg'), 'uploads/test');

    Storage::disk(PublicImage::DISK)->assertExists($path);
});
