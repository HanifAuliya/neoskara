<?php

declare(strict_types=1);

use App\Enums\OrderStatus;

it('only moves orders forward along the state machine', function (OrderStatus $from, OrderStatus $to, bool $allowed): void {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    [OrderStatus::PendingPayment, OrderStatus::Paid, true],
    [OrderStatus::PendingPayment, OrderStatus::Expired, true],
    [OrderStatus::PendingPayment, OrderStatus::Cancelled, true],
    [OrderStatus::Paid, OrderStatus::Processing, true],
    [OrderStatus::Processing, OrderStatus::Shipped, true],
    [OrderStatus::Shipped, OrderStatus::Completed, true],
    [OrderStatus::Paid, OrderStatus::Refunded, true],
    [OrderStatus::Paid, OrderStatus::PendingPayment, false],
    [OrderStatus::Paid, OrderStatus::Cancelled, false],
    [OrderStatus::Expired, OrderStatus::Paid, false],
    [OrderStatus::Cancelled, OrderStatus::PendingPayment, false],
    [OrderStatus::Completed, OrderStatus::Refunded, false],
    [OrderStatus::Shipped, OrderStatus::Processing, false],
]);

it('holds stock only while waiting for payment', function (): void {
    foreach (OrderStatus::cases() as $status) {
        expect($status->holdsReservation())->toBe($status === OrderStatus::PendingPayment);
    }
});
