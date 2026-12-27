<?php

declare(strict_types=1);

namespace App\Actions\Admin\Subscribers;

use App\Actions\Newsletter\SubscribeToNewsletter;
use App\Enums\SubscriberSource;

/**
 * Admin tidak bisa langsung menjadikan seseorang "subscribed": alamat yang ditambah admin tetap
 * menerima email konfirmasi dan baru aktif setelah pemiliknya setuju (UU PDP).
 */
final class AddSubscriber
{
    public function __construct(private readonly SubscribeToNewsletter $subscribe) {}

    public function handle(string $email, ?string $name): void
    {
        $this->subscribe->handle($email, $name, null, SubscriberSource::Admin);
    }
}
