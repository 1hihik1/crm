<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderStatusManager;
use Illuminate\Console\Command;

class RefreshOrderStatuses extends Command
{
    protected $signature = 'orders:refresh-statuses';

    protected $description = 'Автоматически обновляет статусы заказов по истечении времени записи';

    public function handle(OrderStatusManager $manager): int
    {
        $changed = 0;

        Order::query()
            ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->with('payments')
            ->chunkById(100, function ($orders) use ($manager, &$changed) {
                foreach ($orders as $order) {
                    $old = $order->status;
                    $new = $manager->refresh($order);
                    if ($new) {
                        $changed++;
                        $this->line("#{$order->id}: {$old} → {$new}");
                    }
                }
            });

        $this->info("Обновлено заказов: {$changed}");

        return self::SUCCESS;
    }
}
