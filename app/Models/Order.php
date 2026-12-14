<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_READY = 'ready';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'car_id', 'workplace_id', 'employee_id', 'branch_id',
        'ordered_at', 'deadline', 'completed_at', 'status', 'complaint',
        'payment_method', 'promo_code_id', 'promo_discount', 'paid_at',
        'subtotal_amount', 'discount_percent', 'discount_amount', 'buffer_minutes', 'total_amount',
    ];

    protected $casts = [
        'ordered_at' => 'datetime',
        'deadline' => 'datetime',
        'completed_at' => 'datetime',
        'paid_at' => 'datetime',
        'subtotal_amount' => 'float',
        'discount_amount' => 'float',
        'promo_discount' => 'float',
        'total_amount' => 'float',
        'discount_percent' => 'integer',
        'buffer_minutes' => 'integer',
    ];

    public function workplace()
    {
        return $this->belongsTo(Workplace::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function promoCode()
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments->sum('amount');
    }

    public function getDueAmountAttribute(): float
    {
        return max(0, (float) $this->total_amount - $this->paid_amount);
    }

    public function isFullyPaid(): bool
    {
        return $this->due_amount <= 0 && (float) $this->total_amount > 0;
    }

    public function getPaymentStatusAttribute(): string
    {
        if ((float) $this->total_amount <= 0) {
            return 'no_amount';
        }

        if ($this->paid_amount <= 0) {
            return 'unpaid';
        }

        if ($this->isFullyPaid()) {
            return 'paid';
        }

        return 'partial';
    }

    public static function paymentStatusLabel(string $status): string
    {
        return match ($status) {
            'paid' => 'Оплачен',
            'partial' => 'Частично оплачен',
            'unpaid' => 'Не оплачен',
            default => 'Без суммы',
        };
    }

    /** @return array<string, array{label: string, color: string}> */
    public static function statusLabels(): array
    {
        return [
            'new' => ['label' => 'Новый', 'color' => 'bg-blue-100 text-blue-800'],
            'accepted' => ['label' => 'Подтверждён', 'color' => 'bg-sky-100 text-sky-800'],
            'in_progress' => ['label' => 'В работе', 'color' => 'bg-amber-100 text-amber-800'],
            'ready' => ['label' => 'Готов', 'color' => 'bg-violet-100 text-violet-800'],
            'completed' => ['label' => 'Завершён', 'color' => 'bg-emerald-100 text-emerald-800'],
            'cancelled' => ['label' => 'Отменён', 'color' => 'bg-rose-100 text-rose-800'],
        ];
    }

    public static function statusLabel(string $status): string
    {
        return self::statusLabels()[$status]['label'] ?? $status;
    }

    public static function statusColor(string $status): string
    {
        return self::statusLabels()[$status]['color'] ?? 'bg-gray-100 text-gray-800';
    }

    public function getBookingEndAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->deadline?->copy()->addMinutes((int) $this->buffer_minutes);
    }

    public function getDurationMinutesAttribute(): int
    {
        if (! $this->ordered_at || ! $this->deadline) {
            return 0;
        }

        return max(0, $this->ordered_at->diffInMinutes($this->deadline));
    }

    public function applyClientDiscount(): void
    {
        $this->recalculateTotals();
    }

    public function recalculateTotals(): void
    {
        $this->loadMissing('client', 'items');

        $subtotal = (float) $this->items->sum(fn ($item) => $item->price * $item->quantity);
        $percent = (int) ($this->client?->discount ?? 0);
        $percent = max(0, min(100, $percent));
        $clientDiscount = round($subtotal * $percent / 100, 2);

        $promoDiscount = 0.0;
        if ($this->promo_code_id && $promo = $this->promoCode) {
            $serviceSubtotal = (float) $this->items
                ->where('type', 'service')
                ->sum(fn ($item) => $item->price * $item->quantity);

            $promoBase = $promo->service_category
                ? $serviceSubtotal
                : max(0, $subtotal - $clientDiscount);

            $promoDiscount = min(
                $promo->discountFor($promoBase),
                max(0, $subtotal - $clientDiscount)
            );
        }

        $total = max(0, round($subtotal - $clientDiscount - $promoDiscount, 2));

        $this->update([
            'subtotal_amount' => $subtotal,
            'discount_percent' => $percent,
            'discount_amount' => $clientDiscount,
            'promo_discount' => $promoDiscount,
            'total_amount' => $total,
        ]);
    }

    public function markPaidIfComplete(): void
    {
        if ($this->isFullyPaid() && $this->paid_at === null) {
            $this->update(['paid_at' => now()]);
        }
    }
}
