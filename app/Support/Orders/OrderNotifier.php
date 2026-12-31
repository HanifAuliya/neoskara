<?php

declare(strict_types=1);

namespace App\Support\Orders;

use App\Enums\OrderEmail;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mengantrekan email status ke pembeli. Dipanggil setelah transaksi status selesai; kegagalan
 * apa pun di sini hanya dicatat di log, tidak pernah membatalkan perubahan status.
 */
final readonly class OrderNotifier
{
    public function __construct(private OrderEmailSettings $settings) {}

    public function statusChanged(Order $order): void
    {
        $email = OrderEmail::forStatus($order->status);
        if ($email === null || $order->email === '') {
            return;
        }

        try {
            if (! $this->settings->enabled($email)) {
                return;
            }

            Mail::to($order->email)->queue(new OrderStatusMail($order, $email));
        } catch (Throwable $exception) {
            Log::error('Email status pesanan gagal diantrekan.', [
                'order' => $order->number,
                'email' => $email->value,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
