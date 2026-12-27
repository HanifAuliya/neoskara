<?php

declare(strict_types=1);

use App\Support\PublicImage;
use Tests\TestCase;

uses(TestCase::class);

it('serves uploads from the public disk and bundled assets from public/', function (): void {
    expect(PublicImage::url('uploads/products/1/a.jpg'))->toBe(url('storage/uploads/products/1/a.jpg'))
        ->and(PublicImage::url('images/products/kaos.jpg'))->toBe(asset('images/products/kaos.jpg'))
        ->and(PublicImage::isUpload('images/uploads/x.jpg'))->toBeFalse();
});
