<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use DomainException;

/** Perubahan status ditolak: lompatan tidak sah, status sudah berubah duluan, atau data kurang (mis. resi). */
final class InvalidOrderTransition extends DomainException
{
    public static function notAllowed(OrderStatus $from, OrderStatus $to): self
    {
        return new self(__('admin.orders.errors.not_allowed', ['from' => $from->label(), 'to' => $to->label()]));
    }

    public static function trackingRequired(): self
    {
        return new self(__('admin.orders.errors.tracking_required'));
    }
}
