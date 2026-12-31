<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\OrderEmail;
use App\Models\Order;
use App\Support\Rupiah;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email status pesanan (dibuat, dibayar, dikirim, selesai, dibatalkan). Lewat antrean database
 * (cron Hostinger) dan baru masuk antrean setelah transaksi status selesai. Gagal kirim dicoba
 * ulang 3 kali lalu masuk `failed_jobs`; status pesanan tidak terpengaruh.
 */
final class OrderStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public readonly Order $order, public readonly OrderEmail $type)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.order.'.$this->type->value.'.subject', ['number' => $this->order->number]));
    }

    public function content(): Content
    {
        $order = $this->order->loadMissing('items');
        $key = 'mail.order.'.$this->type->value;
        $date = fn ($value): string => $value?->timezone('Asia/Makassar')->translatedFormat('j F Y, H.i').' WITA';

        $lines = [__($key.'.line', ['number' => $order->number])];
        if ($this->type === OrderEmail::Created && $order->stock_reserved_until !== null) {
            $lines[] = __('mail.order.created.pay_before', ['date' => $date($order->stock_reserved_until)]);
        }

        return new Content(
            view: 'mail.order-status',
            text: 'mail.order-status-text',
            with: [
                'preheader' => __($key.'.preheader', ['number' => $order->number]),
                'heading' => __($key.'.heading'),
                'lines' => $lines,
                'items' => $order->items->map(fn ($item): array => [
                    'name' => $item->product_name,
                    'variant' => $item->color_name.' · '.$item->size_code.' · '.$item->quantity.' × '.Rupiah::format($item->unit_price),
                    'total' => Rupiah::format($item->line_total),
                ])->all(),
                'summary' => [
                    __('mail.order.subtotal') => Rupiah::format($order->subtotal_amount),
                    __('mail.order.shipping', ['courier' => trim($order->courier_name.' '.$order->courier_service_name)]) => Rupiah::format($order->shipping_amount),
                    __('mail.order.total') => Rupiah::format($order->total_amount),
                ],
                'tracking' => $this->type === OrderEmail::Shipped && $order->tracking_number !== null ? [
                    'courier' => $order->trackingCourierName(),
                    'number' => $order->tracking_number,
                    'url' => $order->trackingUrl(),
                ] : null,
                'address' => $order->shipping_address['recipient_name'].' · '.$order->addressSummary(),
                'actionText' => __('mail.order.action'),
                'actionUrl' => route('orders.show', $order),
                'footnote' => __('mail.order.footnote'),
            ],
        );
    }
}
