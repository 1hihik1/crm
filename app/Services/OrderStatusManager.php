<?php

namespace App\Services;

use App\Models\Order;

class OrderStatusManager
{
    /**
     * Продвигает статус заказа по времени, если сотрудник забыл сделать это вручную.
     * Возвращает новый статус или null, если изменений нет.
     */
    public function refresh(Order $order): ?string
    {
        if (! $order->ordered_at || in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
            return null;
        }

        $end = $order->deadline?->copy() ?? $order->ordered_at->copy()->addHour();
        $blockEnd = $end->addMinutes((int) $order->buffer_minutes)->addHours(2);

        if (now()->lessThan($blockEnd)) {
            return null;
        }

        $order->loadMissing('payments');

        if ($order->ordered_at->lessThan(now()->subDays(30))) {
            $newStatus = $order->isFullyPaid() ? Order::STATUS_COMPLETED : Order::STATUS_CANCELLED;
            $order->update([
                'status' => $newStatus,
                'completed_at' => $newStatus === Order::STATUS_COMPLETED ? now() : $order->completed_at,
            ]);

            return $newStatus;
        }

        $newStatus = match (true) {
            in_array($order->status, [Order::STATUS_NEW, Order::STATUS_ACCEPTED], true) => Order::STATUS_CANCELLED,
            $order->status === Order::STATUS_IN_PROGRESS => Order::STATUS_READY,
            $order->status === Order::STATUS_READY && $order->isFullyPaid() => Order::STATUS_COMPLETED,
            default => null,
        };

        if (! $newStatus) {
            return null;
        }

        $data = ['status' => $newStatus];
        if ($newStatus === Order::STATUS_COMPLETED) {
            $data['completed_at'] = now();
        }

        $order->update($data);

        return $newStatus;
    }
}
