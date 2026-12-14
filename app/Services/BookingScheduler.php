<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\Workplace;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BookingScheduler
{
    public const SLOT_STEP_MINUTES = 30;

    /**
     * Свободные слоты мастера на дату с учётом длительности услуги и буфера между записями.
     *
     * @return array<int, array{time: string, start: string, workplace_id: int|null, workplace_name: string|null}>
     */
    public function slotsFor(User $master, Carbon $date, int $durationMinutes, int $bufferMinutes): array
    {
        $date = $date->copy()->startOfDay();
        $branch = $master->branch;

        $open = $date->copy()->setTimeFromTimeString($branch?->opens_at ?: '09:00');
        $close = $date->copy()->setTimeFromTimeString($branch?->closes_at ?: '20:00');

        $durationMinutes = max(15, $durationMinutes);
        $bufferMinutes = max(0, $bufferMinutes);

        if ($date->isToday()) {
            $earliest = now()->addMinutes(30)->ceilMinutes(self::SLOT_STEP_MINUTES);
            if ($earliest->greaterThan($open)) {
                $open = $earliest;
            }
        }

        if ($open->greaterThanOrEqualTo($close)) {
            return [];
        }

        $busy = $this->busyIntervalsForMaster($master, $date);
        $workplaces = $this->workplacesForBranch($branch?->id);

        $slots = [];

        for ($start = $open->copy(); $start->copy()->addMinutes($durationMinutes)->lessThanOrEqualTo($close); $start->addMinutes(self::SLOT_STEP_MINUTES)) {
            $end = $start->copy()->addMinutes($durationMinutes);

            if ($this->overlapsAny($start, $end, $bufferMinutes, $busy)) {
                continue;
            }

            $workplace = $workplaces->first(
                fn (Workplace $wp) => ! $this->overlapsAny($start, $end, $bufferMinutes, $this->busyIntervalsForWorkplace($wp->id, $date))
            );

            if ($workplaces->isNotEmpty() && ! $workplace) {
                continue;
            }

            $slots[] = [
                'time' => $start->format('H:i'),
                'start' => $start->toDateTimeString(),
                'workplace_id' => $workplace?->id,
                'workplace_name' => $workplace ? ($workplace->room?->name.' · '.$workplace->name) : null,
            ];
        }

        return $slots;
    }

    public function hasDaySlots(User $master, Carbon $date, int $durationMinutes, int $bufferMinutes): bool
    {
        return $this->slotsFor($master, $date, $durationMinutes, $bufferMinutes) !== [];
    }

    /**
     * Проверка слота перед созданием записи.
     *
     * @throws ValidationException
     */
    public function assertSlotAvailable(User $master, Carbon $start, int $durationMinutes, int $bufferMinutes, ?int $workplaceId = null, ?int $ignoreOrderId = null): void
    {
        $end = $start->copy()->addMinutes($durationMinutes);

        $masterBusy = $this->overlapsAny(
            $start,
            $end,
            $bufferMinutes,
            $this->busyIntervalsForMaster($master, $start->copy()->startOfDay(), $ignoreOrderId)
        );

        if ($masterBusy) {
            throw ValidationException::withMessages([
                'slot' => 'Выбранное время уже занято у этого мастера. Пожалуйста, выберите другой слот.',
            ]);
        }

        if ($workplaceId) {
            $workplaceBusy = $this->overlapsAny(
                $start,
                $end,
                $bufferMinutes,
                $this->busyIntervalsForWorkplace($workplaceId, $start->copy()->startOfDay(), $ignoreOrderId)
            );

            if ($workplaceBusy) {
                throw ValidationException::withMessages([
                    'slot' => 'Выбранный бокс уже занят в это время. Пожалуйста, выберите другой слот.',
                ]);
            }
        }
    }

    /**
     * @return array<int, array{start: Carbon, end: Carbon}>
     */
    protected function busyIntervalsForMaster(User $master, Carbon $date, ?int $ignoreOrderId = null): array
    {
        $query = Order::query()
            ->where('employee_id', $master->id)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereDate('ordered_at', $date->toDateString());

        if ($ignoreOrderId) {
            $query->whereKeyNot($ignoreOrderId);
        }

        return $query->get(['ordered_at', 'deadline', 'buffer_minutes'])
            ->map(fn (Order $order) => [
                'start' => $order->ordered_at,
                'end' => $order->deadline?->copy()->addMinutes((int) $order->buffer_minutes) ?? $order->ordered_at,
            ])
            ->all();
    }

    /**
     * @return array<int, array{start: Carbon, end: Carbon}>
     */
    protected function busyIntervalsForWorkplace(int $workplaceId, Carbon $date, ?int $ignoreOrderId = null): array
    {
        $query = Order::query()
            ->where('workplace_id', $workplaceId)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereDate('ordered_at', $date->toDateString());

        if ($ignoreOrderId) {
            $query->whereKeyNot($ignoreOrderId);
        }

        return $query->get(['ordered_at', 'deadline', 'buffer_minutes'])
            ->map(fn (Order $order) => [
                'start' => $order->ordered_at,
                'end' => $order->deadline?->copy()->addMinutes((int) $order->buffer_minutes) ?? $order->ordered_at,
            ])
            ->all();
    }

    /**
     * @param array<int, array{start: Carbon, end: Carbon}> $intervals
     */
    protected function overlapsAny(Carbon $start, Carbon $end, int $bufferMinutes, array $intervals): bool
    {
        $blockEnd = $end->copy()->addMinutes($bufferMinutes);

        foreach ($intervals as $interval) {
            if ($start->lessThan($interval['end']) && $blockEnd->greaterThan($interval['start'])) {
                return true;
            }
        }

        return false;
    }

    protected function workplacesForBranch(?int $branchId): Collection
    {
        return Workplace::query()
            ->with('room')
            ->when($branchId, fn ($q) => $q->whereHas('room', fn ($r) => $r->where('branch_id', $branchId)))
            ->orderBy('id')
            ->get();
    }
}
