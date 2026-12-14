<?php

use App\Models\Branch;
use App\Models\Car;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Part;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\User;
use App\Notifications\BookingCreated;
use App\Services\BookingScheduler;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public int $step = 1;

    public ?int $service_id = null;
    public ?int $branch_id = null;
    public ?int $employee_id = null;

    public string $month = '';
    public ?string $date = null;
    public ?string $slotStart = null;
    public ?int $slotWorkplaceId = null;

    public ?int $car_id = null;
    public array $ownPartIds = [];
    public array $excludedPartIds = [];
    public ?int $promoCodeId = null;
    public string $payment_method = 'cash';
    public string $complaint = '';

    public ?int $createdOrderId = null;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isClient(), 403);

        $this->month = now()->format('Y-m');

        $cars = Auth::user()->cars()->orderBy('id')->get();
        if ($cars->count() === 1) {
            $this->car_id = $cars->first()->id;
        }
    }

    public function selectService(int $id): void
    {
        $this->service_id = $id;
        $this->employee_id = null;
        $this->slotStart = null;
        $this->slotWorkplaceId = null;
        $this->date = null;
        $this->promoCodeId = null;
        $this->ownPartIds = [];
        $this->excludedPartIds = [];
    }

    public function selectBranch(int $id): void
    {
        $this->branch_id = $id;
        $this->employee_id = null;
        $this->slotStart = null;
        $this->slotWorkplaceId = null;
        $this->date = null;
    }

    public function selectMechanic(int $id): void
    {
        $this->employee_id = $id;
        $this->slotStart = null;
        $this->slotWorkplaceId = null;
        $this->date = null;
        $this->autoSelectDate();
    }

    public function selectDate(string $date): void
    {
        $day = Carbon::parse($date)->startOfDay();
        if ($day->lt(today()->startOfDay()) || $day->gt(today()->addDays(60))) {
            return;
        }

        $this->date = $day->toDateString();
        $this->slotStart = null;
        $this->slotWorkplaceId = null;
    }

    protected function autoSelectDate(): void
    {
        if (! $this->service_id || ! $this->employee_id) {
            return;
        }

        $service = Service::find($this->service_id);
        $master = User::find($this->employee_id);
        if (! $service || ! $master) {
            return;
        }

        $scheduler = app(BookingScheduler::class);
        for ($i = 0; $i <= 30; $i++) {
            $day = today()->addDays($i);
            $slots = $scheduler->slotsFor($master, $day, (int) $service->duration_minutes, (int) $service->buffer_minutes);
            if ($slots !== []) {
                $this->date = $day->toDateString();
                return;
            }
        }
    }

    public function selectSlot(string $start, ?int $workplaceId): void
    {
        $this->slotStart = $start;
        $this->slotWorkplaceId = $workplaceId;
    }

    public function previousMonth(): void
    {
        $this->month = Carbon::createFromFormat('Y-m', $this->month)->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = Carbon::createFromFormat('Y-m', $this->month)->addMonth()->format('Y-m');
    }

    public function toggleOwnPart(int $partId): void
    {
        if (in_array($partId, $this->ownPartIds, true)) {
            $this->ownPartIds = array_values(array_filter($this->ownPartIds, fn ($id) => $id !== $partId));
        } else {
            $this->ownPartIds[] = $partId;
        }
    }

    public function togglePartInclusion(int $partId): void
    {
        if (in_array($partId, $this->excludedPartIds, true)) {
            $this->excludedPartIds = array_values(array_filter($this->excludedPartIds, fn ($id) => $id !== $partId));
        } else {
            $this->excludedPartIds[] = $partId;
        }
    }

    public function useOwnPartsForAll(): void
    {
        $service = $this->service_id ? Service::with('parts')->find($this->service_id) : null;
        if (! $service) {
            return;
        }

        $this->excludedPartIds = [];
        $this->ownPartIds = $service->parts->pluck('id')->all();
    }

    public function selectPromo(?int $id): void
    {
        $this->promoCodeId = $id;
    }

    public function setPaymentMethod(string $method): void
    {
        if (in_array($method, ['cash', 'online'], true)) {
            $this->payment_method = $method;
        }
    }

    public function nextStep(): void
    {
        if ($this->step === 1 && ! $this->service_id) {
            $this->addError('service_id', 'Выберите услугу.');
            return;
        }

        if ($this->step === 2 && (! $this->branch_id || ! $this->employee_id)) {
            $this->addError('employee_id', 'Выберите филиал и мастера.');
            return;
        }

        if ($this->step === 3 && (! $this->date || ! $this->slotStart)) {
            $this->addError('slot', 'Выберите дату и время.');
            return;
        }

        if ($this->step < 4) {
            $this->step++;

            if ($this->step === 3 && ! $this->date) {
                $this->autoSelectDate();
            }
        }
    }

    public function backStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function createBooking(): void
    {
        $user = Auth::user();
        abort_unless($user?->isClient(), 403);

        $this->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'required|exists:branches,id',
            'employee_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'slotStart' => 'required|date',
            'car_id' => 'required|exists:cars,id',
            'promoCodeId' => 'nullable|exists:promo_codes,id',
            'payment_method' => 'required|in:cash,online',
            'complaint' => 'nullable|string|max:500',
        ], [
            'car_id.required' => 'Выберите машину, на которую оформляется заказ.',
            'car_id.exists' => 'Выберите машину из своего гаража.',
            'date.required' => 'Выберите дату записи.',
            'slotStart.required' => 'Выберите время записи.',
            'payment_method.required' => 'Выберите способ оплаты.',
        ]);

        $car = Car::where('user_id', $user->id)->find($this->car_id);
        if (! $car) {
            $this->addError('car_id', 'Выберите автомобиль из своего гаража.');
            return;
        }

        $service = Service::with('parts')->findOrFail($this->service_id);
        $master = User::where('branch_id', $this->branch_id)->findOrFail($this->employee_id);
        $start = Carbon::parse($this->slotStart);
        $end = $start->copy()->addMinutes((int) $service->duration_minutes);

        $promo = $this->promoCodeId
            ? PromoCode::whereKey($this->promoCodeId)
                ->whereHas('users', fn ($q) => $q->whereKey($user->id))
                ->first()
            : null;

        try {
            $order = DB::transaction(function () use ($user, $car, $service, $master, $start, $end, $promo) {
                app(BookingScheduler::class)->assertSlotAvailable(
                    $master,
                    $start,
                    (int) $service->duration_minutes,
                    (int) $service->buffer_minutes,
                    $this->slotWorkplaceId
                );

                $order = Order::create([
                    'user_id' => $user->id,
                    'car_id' => $car->id,
                    'workplace_id' => $this->slotWorkplaceId,
                    'employee_id' => $master->id,
                    'branch_id' => $master->branch_id,
                    'ordered_at' => $start,
                    'deadline' => $end,
                    'status' => Order::STATUS_NEW,
                    'complaint' => $this->complaint ?: null,
                    'payment_method' => $this->payment_method,
                    'promo_code_id' => $promo?->id,
                    'buffer_minutes' => (int) $service->buffer_minutes,
                ]);

                OrderItem::create([
                    'order_id' => $order->id,
                    'type' => 'service',
                    'service_id' => $service->id,
                    'employee_id' => $master->id,
                    'quantity' => 1,
                    'price' => $service->price,
                ]);

                foreach ($service->parts as $part) {
                    if (! $part->isCompatibleWith($car) || in_array($part->id, $this->excludedPartIds, true)) {
                        continue;
                    }

                    $own = in_array($part->id, $this->ownPartIds, true);

                    OrderItem::create([
                        'order_id' => $order->id,
                        'type' => 'part',
                        'part_id' => $part->id,
                        'quantity' => (int) $part->pivot->quantity,
                        'price' => $own ? 0 : $part->retail_price,
                        'is_client_supplied' => $own,
                    ]);
                }

                $order->load('items', 'client', 'promoCode');
                $order->recalculateTotals();

                if ($promo) {
                    DB::table('promo_code_user')
                        ->where('promo_code_id', $promo->id)
                        ->where('user_id', $user->id)
                        ->update(['used_at' => now(), 'order_id' => $order->id, 'updated_at' => now()]);
                    $promo->increment('used_count');
                }

                if ($this->payment_method === 'online') {
                    $total = (float) $order->total_amount;
                    if ($total > 0) {
                        if (! $user->withdrawAmount($total)) {
                            throw ValidationException::withMessages([
                                'payment_method' => 'Недостаточно средств на кошельке. Пополните баланс или выберите оплату наличными.',
                            ]);
                        }

                        Payment::create([
                            'order_id' => $order->id,
                            'user_id' => $user->id,
                            'paid_at' => now(),
                            'amount' => $total,
                            'method' => 'wallet',
                        ]);

                        $order->update(['paid_at' => now()]);
                    }
                }

                return $order;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->addError('booking', 'Не удалось оформить запись: '.$e->getMessage());
            return;
        }

        $this->createdOrderId = $order->id;
        $this->step = 5;

        $recipients = User::role('admin')->get()
            ->push(User::find($order->employee_id))
            ->filter()
            ->unique('id');

        Notification::send($recipients, new BookingCreated($order));
    }

    public function with(): array
    {
        $service = $this->service_id ? Service::with('parts')->find($this->service_id) : null;
        $master = $this->employee_id ? User::find($this->employee_id) : null;

        return [
            'services' => Service::orderBy('category')->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'mechanics' => $this->mechanics(),
            'timeSlots' => $this->slots($service, $master),
            'cars' => Auth::user()->cars()->orderBy('brand')->get(),
            'serviceParts' => $this->serviceParts($service),
            'promoCodes' => $this->promoCodes($service),
            'summary' => $this->summary($service),
            'monthCarbon' => Carbon::createFromFormat('Y-m', $this->month)->startOfMonth(),
            'balance' => Auth::user()->getBalance(),
            'selectedService' => $service,
            'selectedMaster' => $master,
            'selectedCar' => $this->car_id ? Car::find($this->car_id) : null,
        ];
    }

    protected function mechanics()
    {
        if (! $this->branch_id || ! $this->service_id) {
            return collect();
        }

        return User::query()
            ->where('branch_id', $this->branch_id)
            ->where(fn ($q) => $q->where('staff_role', User::STAFF_MECHANIC)->orWhere('position', 'like', '%механ%'))
            ->whereHas('mechanicServices', fn ($q) => $q->whereKey($this->service_id))
            ->with('mechanicServices')
            ->orderBy('name')
            ->get();
    }

    protected function slots(?Service $service, ?User $master): array
    {
        if (! $service || ! $master || ! $this->date) {
            return [];
        }

        return app(BookingScheduler::class)->slotsFor(
            $master,
            Carbon::parse($this->date),
            (int) $service->duration_minutes,
            (int) $service->buffer_minutes
        );
    }

    protected function serviceParts(?Service $service)
    {
        if (! $service) {
            return collect();
        }

        $car = $this->car_id ? Car::find($this->car_id) : null;
        $service->loadMissing('parts');

        return $service->parts
            ->filter(fn (Part $part) => ! $car || $part->isCompatibleWith($car))
            ->values();
    }

    protected function promoCodes(?Service $service)
    {
        return Auth::user()->availablePromoCodes()
            ->get()
            ->filter(fn (PromoCode $promo) => $promo->isAvailable() && $promo->appliesToCategory($service?->category))
            ->values();
    }

    protected function summary(?Service $service): array
    {
        $user = Auth::user();
        $servicePrice = (float) ($service?->price ?? 0);

        $partsTotal = 0.0;
        foreach ($this->serviceParts($service) as $part) {
            if (in_array($part->id, $this->ownPartIds, true) || in_array($part->id, $this->excludedPartIds, true)) {
                continue;
            }
            $partsTotal += (float) $part->retail_price * (int) $part->pivot->quantity;
        }

        $subtotal = $servicePrice + $partsTotal;
        $discountPercent = (int) ($user->discount ?? 0);
        $clientDiscount = round($subtotal * $discountPercent / 100, 2);

        $promoDiscount = 0.0;
        if ($this->promoCodeId && $promo = PromoCode::find($this->promoCodeId)) {
            $promoBase = $promo->service_category
                ? $servicePrice
                : max(0, $subtotal - $clientDiscount);

            $promoDiscount = min(
                $promo->discountFor($promoBase),
                max(0, $subtotal - $clientDiscount)
            );
        }

        $total = max(0, round($subtotal - $clientDiscount - $promoDiscount, 2));

        return [
            'service_price' => $servicePrice,
            'parts_total' => $partsTotal,
            'subtotal' => $subtotal,
            'discount_percent' => $discountPercent,
            'client_discount' => $clientDiscount,
            'promo_discount' => $promoDiscount,
            'total' => $total,
            'duration' => (int) ($service?->duration_minutes ?? 0),
            'buffer' => (int) ($service?->buffer_minutes ?? 0),
        ];
    }
}; ?>

<div>
    {{-- Шапка --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Онлайн-запись</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Записаться в автосервис</h1>
            <p class="mt-1 muted">Выберите услугу, филиал, мастера и удобное время. Слот закрепится за вами сразу после подтверждения.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="chip hover:bg-stone-50">← В кабинет</a>
    </div>

    {{-- Шаги --}}
    <div class="mb-6 flex flex-wrap items-center gap-2 text-xs font-semibold text-stone-500">
        @foreach([1 => 'Услуга', 2 => 'Филиал и мастер', 3 => 'Дата и время', 4 => 'Авто и оплата'] as $number => $label)
            <div class="flex items-center gap-2">
                <span class="step-dot {{ $step === $number ? 'bg-teal-700 text-white' : ($step > $number ? 'bg-teal-100 text-teal-800' : 'bg-stone-100 text-stone-400') }}">
                    @if($step > $number)<x-icon name="check" class="h-4 w-4" />@else{{ $number }}@endif
                </span>
                <span class="{{ $step === $number ? 'text-stone-900' : '' }}">{{ $label }}</span>
            </div>
            @if(! $loop->last)<span class="text-stone-300">·</span>@endif
        @endforeach
    </div>

    @error('booking')
        <div class="mb-5 alert-error">{{ $message }}</div>
    @enderror

    @if($step === 5)
        <div class="card card-pad mx-auto max-w-2xl text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                <x-icon name="check" class="h-9 w-9" />
            </div>
            <h2 class="mt-4 text-2xl font-extrabold text-stone-900">Запись оформлена!</h2>
            <p class="mt-2 muted">Заказ #{{ $createdOrderId }} отправлен менеджеру. Мы уже закрепили выбранное время за вашим мастером.</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('orders.detail', $createdOrderId) }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Открыть заказ</a>
                <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50">Записаться ещё раз</a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">
            <div class="card card-pad">
                {{-- Шаг 1: услуга --}}
                @if($step === 1)
                    <h2 class="section-title">Какую услугу вам нужно выполнить?</h2>
                    <p class="muted mt-1">Время выполнения и необходимые запчасти подтянутся автоматически.</p>
                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach($services as $service)
                            <button type="button" wire:click="selectService({{ $service->id }})"
                                    class="rounded-2xl border p-4 text-left transition {{ $service_id === $service->id ? 'border-teal-600 bg-teal-50/60 ring-2 ring-teal-200' : 'border-stone-200 bg-white hover:border-teal-300 hover:bg-stone-50' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-sm font-bold text-stone-900">{{ $service->name }}</span>
                                    <span class="shrink-0 text-sm font-extrabold text-teal-800">{{ number_format($service->price, 0, '.', ' ') }} ₽</span>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] font-semibold text-stone-500">
                                    <span class="badge bg-stone-100 text-stone-600">{{ $service->category_label }}</span>
                                    <span class="inline-flex items-center gap-1"><x-icon name="clock" class="h-3.5 w-3.5" />{{ $service->duration_label }}</span>
                                </div>
                                @if($service->description)
                                    <p class="mt-2 line-clamp-2 text-xs text-stone-500">{{ $service->description }}</p>
                                @endif
                            </button>
                        @endforeach
                    </div>
                    @error('service_id')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
                @endif

                {{-- Шаг 2: филиал и мастер --}}
                @if($step === 2)
                    <h2 class="section-title">Филиал и мастер</h2>
                    <p class="muted mt-1">Мастера показаны только те, кто выполняет выбранную услугу.</p>

                    <div class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-3">
                        @foreach($branches as $branch)
                            <button type="button" wire:click="selectBranch({{ $branch->id }})"
                                    class="rounded-2xl border p-4 text-left transition {{ $branch_id === $branch->id ? 'border-teal-600 bg-teal-50/60 ring-2 ring-teal-200' : 'border-stone-200 hover:border-teal-300 hover:bg-stone-50' }}">
                                <div class="flex items-center gap-2 text-sm font-bold text-stone-900"><x-icon name="building" class="h-4 w-4 text-teal-700" />{{ $branch->name }}</div>
                                <div class="mt-1 text-xs text-stone-500">{{ $branch->full_address }}</div>
                                <div class="mt-2 text-[11px] font-semibold text-stone-400">{{ $branch->working_hours }} · {{ $branch->phone }}</div>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        <h3 class="text-sm font-bold text-stone-800">Мастера</h3>
                        @if(! $branch_id)
                            <p class="mt-2 text-sm text-stone-400">Сначала выберите филиал.</p>
                        @elseif($mechanics->isEmpty())
                            <p class="mt-2 text-sm text-stone-500">В этом филиале нет мастеров по выбранной услуге. Попробуйте другой филиал.</p>
                        @else
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @foreach($mechanics as $mechanic)
                                    <button type="button" wire:click="selectMechanic({{ $mechanic->id }})"
                                            class="flex items-center gap-3 rounded-2xl border p-4 text-left transition {{ $employee_id === $mechanic->id ? 'border-teal-600 bg-teal-50/60 ring-2 ring-teal-200' : 'border-stone-200 hover:border-teal-300 hover:bg-stone-50' }}">
                                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-teal-100 text-sm font-extrabold text-teal-800">{{ mb_strtoupper(mb_substr($mechanic->name, 0, 1)) }}</span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold text-stone-900">{{ $mechanic->full_name }}</span>
                                            <span class="block truncate text-xs text-stone-500">{{ $mechanic->mechanicServices->pluck('name')->join(' · ') }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        @error('employee_id')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endif

                {{-- Шаг 3: календарь и время --}}
                @if($step === 3)
                    <h2 class="section-title">Дата и время</h2>
                    <p class="muted mt-1">Свободные слоты рассчитаны с учётом длительности услуги и перерыва между записями ({{ $selectedService?->buffer_minutes ?? 20 }} мин).</p>

                    <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-[1fr_1fr]">
                        <div class="rounded-2xl border border-stone-200 p-4">
                            <div class="mb-3 flex items-center justify-between">
                                <button type="button" wire:click="previousMonth" class="rounded-lg border border-stone-200 p-1.5 text-stone-500 hover:bg-stone-50"><x-icon name="chevron-left" class="h-4 w-4" /></button>
                                <div class="text-sm font-bold text-stone-900">{{ $monthCarbon->translatedFormat('F Y') }}</div>
                                <button type="button" wire:click="nextMonth" class="rounded-lg border border-stone-200 p-1.5 text-stone-500 hover:bg-stone-50"><x-icon name="chevron-right" class="h-4 w-4" /></button>
                            </div>
                            <div class="calendar-grid">
                                @foreach(['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $dow)
                                    <div class="calendar-dow">{{ $dow }}</div>
                                @endforeach
                                @for($i = 0; $i < $monthCarbon->dayOfWeekIso - 1; $i++)
                                    <div></div>
                                @endfor
                                @for($day = 1; $day <= $monthCarbon->daysInMonth; $day++)
                                    @php
                                        $dayDate = $monthCarbon->copy()->day($day);
                                        $isPast = $dayDate->lt(today()->startOfDay());
                                        $isFar = $dayDate->isAfter(today()->addDays(60));
                                        $isSelected = $date === $dayDate->toDateString();
                                    @endphp
                                    <button type="button"
                                            @if(!$isPast && !$isFar) wire:click="selectDate('{{ $dayDate->toDateString() }}')" @endif
                                            class="calendar-day {{ $isSelected ? 'calendar-day-selected' : '' }} {{ ($isPast || $isFar) ? 'calendar-day-disabled' : '' }} {{ $dayDate->isToday() && !$isSelected ? 'ring-1 ring-teal-300' : '' }}">
                                        {{ $day }}
                                    </button>
                                @endfor
                            </div>
                        </div>

                        <div class="rounded-2xl border border-stone-200 p-4">
                            <h3 class="text-sm font-bold text-stone-900">
                                {{ $date ? \Carbon\Carbon::parse($date)->translatedFormat('d F, l') : 'Выберите дату' }}
                            </h3>
                            @if(! $date)
                                <p class="mt-2 text-sm text-stone-400">Когда удобно приехать?</p>
                            @elseif(empty($timeSlots))
                                <p class="mt-2 text-sm text-amber-700">На эту дату свободных слотов нет. Попробуйте другой день.</p>
                            @else
                                <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                                    @foreach($timeSlots as $slot)
                                        <button type="button" wire:click="selectSlot('{{ $slot['start'] }}', {{ $slot['workplace_id'] ?? 'null' }})"
                                                class="slot {{ $slotStart === $slot['start'] ? 'slot-active' : '' }}">
                                            {{ $slot['time'] }}
                                        </button>
                                    @endforeach
                                </div>
                                @if($slotStart)
                                    <p class="mt-3 text-xs text-stone-500">Бокс: {{ collect($timeSlots)->firstWhere('start', $slotStart)['workplace_name'] ?? 'будет назначен' }}</p>
                                @endif
                            @endif
                            @error('slot')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endif

                {{-- Шаг 4: авто, запчасти, оплата --}}
                @if($step === 4)
                    <h2 class="section-title">Автомобиль, запчасти и оплата</h2>

                    <div class="mt-4">
                        <label class="label">Автомобиль</label>
                        @if($cars->isEmpty())
                            <div class="alert-info">У вас ещё нет автомобиля. <a href="{{ route('cars.index') }}" class="font-bold underline">Добавьте автомобиль</a>, чтобы записаться.</div>
                        @else
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach($cars as $car)
                                    <button type="button" wire:click="$set('car_id', {{ $car->id }})"
                                            class="rounded-xl border p-3 text-left text-sm transition {{ $car_id === $car->id ? 'border-teal-600 bg-teal-50/60 ring-2 ring-teal-200' : 'border-stone-200 hover:border-teal-300' }}">
                                        <span class="font-bold text-stone-900">{{ $car->brand }} {{ $car->model }}</span>
                                        <span class="block text-xs text-stone-500">{{ $car->year }} · {{ $car->license_plate ?: 'без номера' }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        @error('car_id')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-stone-800">Необходимые запчасти</h3>
                            <div class="flex items-center gap-3">
                                <button type="button" wire:click="useOwnPartsForAll" class="text-[11px] font-bold text-teal-700 hover:underline">Все со своими</button>
                                <span class="text-[11px] font-semibold text-stone-400">Отметьте, если привезёте своё</span>
                            </div>
                        </div>
                        @if($serviceParts->isEmpty())
                            <p class="mt-2 text-sm text-stone-400">Для этой услуги запчасти не требуются.</p>
                        @else
                            <div class="mt-3 space-y-2">
                                @foreach($serviceParts as $part)
                                    @php $excluded = in_array($part->id, $excludedPartIds, true); @endphp
                                    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-stone-200 p-3 {{ $excluded ? 'opacity-60' : '' }}">
                                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-stone-100 text-stone-500">
                                            <x-icon name="package" class="h-5 w-5" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-sm font-semibold text-stone-900">{{ $part->name }} <span class="text-xs font-normal text-stone-400">× {{ $part->pivot->quantity }}</span></div>
                                            <div class="text-xs text-stone-500">{{ number_format($part->retail_price, 2, '.', ' ') }} ₽ · на складе {{ $part->stock_quantity }} шт. @if(!$part->pivot->is_required)<span class="text-stone-400">· опционально</span>@endif</div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-600">
                                                <input type="checkbox" wire:click="toggleOwnPart({{ $part->id }})" @checked(in_array($part->id, $ownPartIds, true)) @disabled($excluded) class="rounded border-stone-300 text-teal-600 focus:ring-teal-500 disabled:opacity-40">
                                                Со своей
                                            </label>
                                            @if(!$part->pivot->is_required)
                                                <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-500">
                                                    <input type="checkbox" wire:click="togglePartInclusion({{ $part->id }})" @checked($excluded) class="rounded border-stone-300 text-stone-500 focus:ring-stone-400">
                                                    Не нужно
                                                </label>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <h3 class="text-sm font-bold text-stone-800">Промокод</h3>
                            @if($promoCodes->isEmpty())
                                <p class="mt-2 text-sm text-stone-400">Доступных промокодов нет.</p>
                            @else
                                <div class="mt-2 space-y-2">
                                    <button type="button" wire:click="selectPromo(null)" class="flex w-full items-center justify-between rounded-xl border p-3 text-left text-sm {{ $promoCodeId === null ? 'border-teal-600 bg-teal-50/60' : 'border-stone-200' }}">
                                        <span class="font-semibold text-stone-700">Без промокода</span>
                                    </button>
                                    @foreach($promoCodes as $promo)
                                        <button type="button" wire:click="selectPromo({{ $promo->id }})"
                                                class="flex w-full items-center justify-between rounded-xl border p-3 text-left text-sm {{ $promoCodeId === $promo->id ? 'border-teal-600 bg-teal-50/60' : 'border-stone-200 hover:border-teal-300' }}">
                                            <span>
                                                <span class="font-semibold text-stone-800">{{ $promo->title }}</span>
                                                <span class="block text-xs text-stone-500">{{ $promo->code }} · до {{ $promo->expires_at?->format('d.m.Y') }}</span>
                                            </span>
                                            <span class="badge bg-amber-100 text-amber-800">{{ $promo->type_label }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-sm font-bold text-stone-800">Способ оплаты</h3>
                            <div class="mt-2 space-y-2">
                                <button type="button" wire:click="setPaymentMethod('cash')" class="flex w-full items-center gap-3 rounded-xl border p-3 text-left {{ $payment_method === 'cash' ? 'border-teal-600 bg-teal-50/60' : 'border-stone-200' }}">
                                    <x-icon name="cash" class="h-5 w-5 text-teal-700" />
                                    <span><span class="block text-sm font-semibold text-stone-800">Наличными при визите</span><span class="block text-xs text-stone-500">Оплатить на месте после выполнения работ</span></span>
                                </button>
                                <button type="button" wire:click="setPaymentMethod('online')" class="flex w-full items-center gap-3 rounded-xl border p-3 text-left {{ $payment_method === 'online' ? 'border-teal-600 bg-teal-50/60' : 'border-stone-200' }}">
                                    <x-icon name="wallet" class="h-5 w-5 text-teal-700" />
                                    <span>
                                        <span class="block text-sm font-semibold text-stone-800">Безналично с кошелька</span>
                                        <span class="block text-xs text-stone-500">Баланс: {{ number_format($balance, 2, '.', ' ') }} ₽</span>
                                    </span>
                                </button>
                            </div>
                            @if($payment_method === 'online' && $balance < $summary['total'])
                                <p class="mt-2 text-xs font-medium text-amber-700">На балансе недостаточно средств. <a href="{{ route('wallet.index') }}" class="underline">Пополнить кошелёк</a></p>
                            @endif
                            @error('payment_method')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-6">
                        <label class="label">Комментарий / жалоба (необязательно)</label>
                        <textarea wire:model="complaint" rows="3" class="field" placeholder="Опишите, что беспокоит: например, стук справа спереди или нужно заменить правую переднюю покрышку"></textarea>
                        @error('complaint')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="mt-7 flex items-center justify-between border-t border-stone-100 pt-5">
                    <button type="button" wire:click="backStep" class="inline-flex items-center gap-2 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50 {{ $step === 1 ? 'invisible' : '' }}">
                        <x-icon name="chevron-left" class="h-4 w-4" /> Назад
                    </button>

                    @if($step < 4)
                        <button type="button" wire:click="nextStep" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800">
                            Далее <x-icon name="chevron-right" class="h-4 w-4" />
                        </button>
                    @else
                        <button type="button" wire:click="createBooking" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800 disabled:opacity-50">
                            <span wire:loading.remove wire:target="createBooking">Подтвердить запись</span>
                            <span wire:loading wire:target="createBooking">Оформляем…</span>
                            <x-icon name="check" class="h-4 w-4" />
                        </button>
                    @endif
                </div>
            </div>

            {{-- Сводка --}}
            <aside class="card card-pad h-fit xl:sticky xl:top-6">
                <div class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Ваша запись</div>

                @if($selectedService)
                    <div class="mt-3 rounded-xl bg-stone-50 p-3 ring-1 ring-stone-100">
                        <div class="text-sm font-bold text-stone-900">{{ $selectedService->name }}</div>
                        <div class="mt-1 flex items-center gap-2 text-xs text-stone-500">
                            <x-icon name="clock" class="h-3.5 w-3.5" /> {{ $selectedService->duration_label }} + {{ $selectedService->buffer_minutes }} мин перерыв
                        </div>
                    </div>
                @endif

                <dl class="mt-4 space-y-2 text-sm">
                    @if($selectedMaster)
                        <div class="flex justify-between gap-3"><dt class="text-stone-500">Мастер</dt><dd class="text-right font-semibold text-stone-800">{{ $selectedMaster->full_name }}</dd></div>
                    @endif
                    @if($branch_id)
                        <div class="flex justify-between gap-3"><dt class="text-stone-500">Филиал</dt><dd class="text-right font-semibold text-stone-800">{{ $branches->firstWhere('id', $branch_id)?->name }}</dd></div>
                    @endif
                    @if($slotStart)
                        <div class="flex justify-between gap-3"><dt class="text-stone-500">Время</dt><dd class="text-right font-semibold text-stone-800">{{ \Carbon\Carbon::parse($slotStart)->format('d.m.Y H:i') }}</dd></div>
                    @endif
                    @if($selectedCar)
                        <div class="flex justify-between gap-3"><dt class="text-stone-500">Авто</dt><dd class="text-right font-semibold text-stone-800">{{ $selectedCar->brand }} {{ $selectedCar->model }}</dd></div>
                    @endif
                </dl>

                <div class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-sm">
                    <div class="flex justify-between"><span class="text-stone-500">Работа</span><span class="font-semibold">{{ number_format($summary['service_price'], 0, '.', ' ') }} ₽</span></div>
                    <div class="flex justify-between"><span class="text-stone-500">Запчасти</span><span class="font-semibold">{{ number_format($summary['parts_total'], 0, '.', ' ') }} ₽</span></div>
                    @if($summary['client_discount'] > 0)
                        <div class="flex justify-between text-teal-700"><span>Скидка {{ $summary['discount_percent'] }}%</span><span>−{{ number_format($summary['client_discount'], 0, '.', ' ') }} ₽</span></div>
                    @endif
                    @if($summary['promo_discount'] > 0)
                        <div class="flex justify-between text-amber-700"><span>Промокод</span><span>−{{ number_format($summary['promo_discount'], 0, '.', ' ') }} ₽</span></div>
                    @endif
                    <div class="flex items-end justify-between border-t border-stone-100 pt-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-stone-500">Итого</span>
                        <span class="text-2xl font-extrabold text-teal-800">{{ number_format($summary['total'], 0, '.', ' ') }} ₽</span>
                    </div>
                </div>

                <p class="mt-4 flex items-start gap-2 text-[11px] leading-relaxed text-stone-400">
                    <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                    Время мастера и бокса блокируется сразу после подтверждения. Двойная запись на один слот невозможна.
                </p>
            </aside>
        </div>
    @endif
</div>
