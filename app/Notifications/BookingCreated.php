<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingCreated extends Notification
{
    use Queueable;

    public function __construct(public Order $order)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $order = $this->order->loadMissing(['client', 'employee', 'branch', 'items.service']);
        $services = $order->items
            ->where('type', 'service')
            ->map(fn ($item) => $item->service?->name)
            ->filter()
            ->join(', ');

        $client = $order->client?->full_name ?: ($order->client?->name ?? 'Клиент');
        $master = $order->employee?->full_name ?: ($order->employee?->name ?? 'мастер');
        $when = $order->ordered_at?->translatedFormat('d F, H:i');

        return [
            'kind' => 'booking',
            'order_id' => $order->id,
            'client' => $client,
            'master' => $master,
            'service' => $services,
            'branch' => $order->branch?->name,
            'datetime' => $when,
            'title' => 'Новая запись в автосервис',
            'body' => $client.' записался на «'.$services.'» '.$when.' к мастеру '.$master,
            'url' => route('orders.detail', $order->id),
        ];
    }
}
