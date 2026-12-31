<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\InvalidOrderTransition;
use App\Services\OrderStatusService;
use App\Support\Orders\TrackingLink;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Admin mengubah status pesanan dari CMS. Validasi input di sini; aturan status, stok, riwayat,
 * dan email di OrderStatusService. "Dibayar" sementara manual (sebelum Midtrans, Tahap 6).
 */
final readonly class ChangeOrderStatus
{
    public function __construct(private OrderStatusService $statuses) {}

    /**
     * @param  array{status: string, note?: string|null, tracking_courier?: string|null, tracking_number?: string|null}  $input
     *
     * @throws ValidationException
     */
    public function handle(User $admin, Order $order, array $input): Order
    {
        if (! $admin->isAdmin()) {
            throw new LogicException('Hanya admin yang mengubah status pesanan.');
        }

        $allowed = array_map(fn (OrderStatus $status): string => $status->value, $order->status->adminNextStatuses());
        $shipping = $input['status'] === OrderStatus::Shipped->value;

        $data = validator($input, [
            'status' => ['required', 'string', Rule::in($allowed)],
            'note' => ['nullable', 'string', 'max:255'],
            'tracking_courier' => [Rule::requiredIf($shipping), 'nullable', 'string', Rule::in(array_keys(TrackingLink::couriers()))],
            // Huruf, angka, dan tanda hubung saja: nomor resi semua kurir besar memakai format ini.
            'tracking_number' => [Rule::requiredIf($shipping), 'nullable', 'string', 'min:6', 'max:40', 'regex:/^[A-Za-z0-9-]+$/'],
        ], [], [
            'status' => __('admin.orders.next_status'),
            'note' => __('admin.orders.note'),
            'tracking_courier' => __('admin.orders.tracking_courier'),
            'tracking_number' => __('admin.orders.tracking_number'),
        ])->validate();

        $to = OrderStatus::from($data['status']);
        $tracking = $to === OrderStatus::Shipped
            ? ['courier' => (string) $data['tracking_courier'], 'number' => strtoupper((string) $data['tracking_number'])]
            : null;

        try {
            return $this->statuses->transition($order, $to, 'admin:'.$admin->id, $data['note'] ?? null, $tracking);
        } catch (InvalidOrderTransition $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }
    }
}
