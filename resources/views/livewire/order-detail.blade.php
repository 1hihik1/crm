<?php

use App\Models\Car;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Part;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Models\Workplace;
use App\Services\BookingScheduler;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public ?Order $order = null;
    public bool $isNew = false;

    public ?int $user_id = null;
    public ?int $car_id = null;
    public ?int $workplace_id = null;
    public ?int $employee_id = null;
    public ?string $ordered_at = null;
    public ?string $deadline = null;
    public ?string $completed_at = null;
    public string $status = 'new';
    public string $complaint = '';
    public string $payment_method = 'cash';
    public float $total_amount = 0;
    public float $subtotal_amount = 0;
    public int $discount_percent = 0;
    public float $discount_amount = 0;
    public float $promo_discount = 0;

    public string $newItemType = 'part';
    public ?int $newItemId = null;
    public int $newItemQty = 1;

    public bool $showPaymentModal = false;
    public string $pendingPaymentMethod = 'cash';

    public $clients = [];
    public $cars = [];
    public $employees = [];
    public $workplaces = [];
    public $availableParts = [];
    public $availableServices = [];

    public function mount(string $id): void
    {
        $user = Auth::user();
        $this->clients = User::role('client')->get();
        $this->employees = User::role('employee')->orderBy('name')->get();
        $this->workplaces = Workplace::with('room.branch')->get();
        $this->availableParts = Part::orderBy('name')->get();
        $this->availableServices = Service::orderBy('name')->get();

        if ($id === 'new') {
            abort_unless($user->isAdmin() || $user->isManager(), 403);
            $this->isNew = true;
            $this->ordered_at = now()->format('Y-m-d\TH:i');
            $this->employee_id = Auth::id();
        } else {
            $this->loadOrder((int) $id);
            $this->authorizeOrder($this->order, $user);
        }
    }

    protected function authorizeOrder(Order $order, User $user): void
    {
        $allowed = $user->isAdmin()
            || ($user->isManager())
            || ($user->isMechanic() && $order->employee_id === $user->id)
            || ($user->isClient() && $order->user_id === $user->id);

        abort_unless($allowed, 403);
    }

    public function getPaidAmountProperty(): float
    {
        return $this->order ? (float) $this->order->payments->sum('amount') : 0;
    }

    public function getDueAmountProperty(): float
    {
        return max(0, $this->total_amount - $this->paidAmount);
    }

    protected function assertWorkplaceAvailable(array $validated): void
    {
        $workplaceId = $validated['workplace_id'] ?? null;
        $status = $validated['status'] ?? $this->status;

        if (! $workplaceId || ! in_array($status, ['accepted', 'in_progress', 'ready'], true)) {
            return;
        }

        $query = Order::where('workplace_id', $workplaceId)
            ->whereIn('status', ['accepted', 'in_progress', 'ready']);

        if (! $this->isNew && $this->order) {
            $query->whereKeyNot($this->order->id);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'workplace_id' => 'Этот бокс уже занят другим активным заказом.',
            ]);
        }
    }

    public function updatedUserId($value): void
    {
        $this->car_id = null;
        $this->cars = $value ? Car::where('user_id', $value)->get() : [];
    }

    protected function assertMasterAvailable(array $validated): void
    {
        if (! in_array($validated['status'] ?? $this->status, ['new', 'accepted', 'in_progress', 'ready'], true)) {
            return;
        }

        $start = Carbon::parse($validated['ordered_at']);
        $end = ! empty($validated['deadline']) ? Carbon::parse($validated['deadline']) : $start->copy()->addHour();
        $duration = max(15, (int) $start->diffInMinutes($end));
        $buffer = (int) ($this->order?->buffer_minutes ?? 20);

        app(BookingScheduler::class)->assertSlotAvailable(
            User::findOrFail($validated['employee_id']),
            $start,
            $duration,
            $buffer,
            $validated['workplace_id'] ?? null,
            $this->order?->id
        );
    }

    protected function loadOrder(int $id): void
    {
        $this->order = Order::with(['items.part', 'items.service', 'payments', 'client', 'car', 'branch', 'workplace', 'promoCode', 'employee'])
            ->findOrFail($id);
        $this->isNew = false;

        $this->user_id = $this->order->user_id;
        $this->car_id = $this->order->car_id;
        $this->workplace_id = $this->order->workplace_id;
        $this->employee_id = $this->order->employee_id;
        $this->ordered_at = $this->order->ordered_at?->format('Y-m-d\TH:i');
        $this->deadline = $this->order->deadline?->format('Y-m-d\TH:i');
        $this->completed_at = $this->order->completed_at?->format('Y-m-d\TH:i');
        $this->status = $this->order->status;
        $this->complaint = (string) ($this->order->complaint ?? '');
        $this->payment_method = $this->order->payment_method ?? 'cash';
        $this->total_amount = (float) $this->order->total_amount;
        $this->subtotal_amount = (float) $this->order->subtotal_amount;
        $this->discount_percent = (int) $this->order->discount_percent;
        $this->discount_amount = (float) $this->order->discount_amount;
        $this->promo_discount = (float) $this->order->promo_discount;

        $this->cars = Car::where('user_id', $this->user_id)->get();

        unset($this->paidAmount, $this->dueAmount);
    }

    public function saveOrder()
    {
        $user = Auth::user();
        if ($user->isClient()) {
            abort(403);
        }

        if ($this->isNew) {
            $validated = $this->validate([
                'user_id' => 'required|exists:users,id',
                'car_id' => 'required|exists:cars,id',
                'workplace_id' => 'nullable|exists:workplaces,id',
                'employee_id' => 'required|exists:users,id',
                'ordered_at' => 'required|date',
                'deadline' => 'nullable|date|after_or_equal:ordered_at',
                'status' => 'required|string',
                'complaint' => 'nullable|string|max:500',
                'payment_method' => 'required|in:cash,online',
            ]);

            $this->assertWorkplaceAvailable($validated);
            $this->assertMasterAvailable($validated);

            $order = Order::create($validated + [
                'branch_id' => Workplace::find($this->workplace_id)?->room?->branch_id,
                'buffer_minutes' => 20,
                'total_amount' => 0,
            ]);

            return redirect()->route('orders.detail', $order->id)->with('message', 'Заказ создан. Добавьте услуги и запчасти.');
        }

        if ($user->isMechanic()) {
            $this->validate([
                'complaint' => 'nullable|string|max:500',
                'status' => 'required|in:in_progress,ready',
            ]);

            $this->order->update([
                'complaint' => $this->complaint ?: null,
                'status' => $this->status,
                'completed_at' => null,
            ]);
            session()->flash('message', 'Заказ обновлён мастером.');

            return;
        }

        $validated = $this->validate([
            'user_id' => 'required|exists:users,id',
            'car_id' => 'required|exists:cars,id',
            'workplace_id' => 'nullable|exists:workplaces,id',
            'employee_id' => 'required|exists:users,id',
            'ordered_at' => 'required|date',
            'deadline' => 'nullable|date|after_or_equal:ordered_at',
            'status' => 'required|string',
            'complaint' => 'nullable|string|max:500',
            'payment_method' => 'required|in:cash,online',
        ]);

        if ($validated['status'] === Order::STATUS_COMPLETED && ! $this->order->isFullyPaid()) {
            $this->addError('status', 'Нельзя завершить неоплаченный заказ. Сначала примите оплату.');
            return;
        }

        $this->assertWorkplaceAvailable($validated);

        if ($validated['status'] === Order::STATUS_COMPLETED) {
            $validated['completed_at'] = now();
        }

        $validated['branch_id'] = Workplace::find($this->workplace_id)?->room?->branch_id;
        $this->order->update($validated);
        $this->loadOrder($this->order->id);
        session()->flash('message', 'Данные заказа обновлены.');
    }

    public function addItem(): void
    {
        abort_unless(Auth::user()->isAdmin() || Auth::user()->isManager(), 403);
        abort_if($this->isNew, 403);

        $this->validate([
            'newItemType' => 'required|in:part,service',
            'newItemId' => 'required|integer',
            'newItemQty' => 'required|integer|min:1',
        ]);

        $service = null;

        if ($this->newItemType === 'part') {
            $price = Part::findOrFail($this->newItemId)->retail_price;
        } else {
            $service = Service::findOrFail($this->newItemId);
            $price = $service->price;

            if ($this->order->ordered_at && $this->order->employee_id) {
                $currentDuration = $this->order->items
                    ->where('type', 'service')
                    ->sum(fn ($item) => ($item->service?->duration_minutes ?? 60) * (int) $item->quantity);

                $newDuration = $currentDuration + ((int) $service->duration_minutes * $this->newItemQty);

                try {
                    app(BookingScheduler::class)->assertSlotAvailable(
                        User::findOrFail($this->order->employee_id),
                        $this->order->ordered_at,
                        $newDuration,
                        (int) ($this->order->buffer_minutes ?? 20),
                        $this->order->workplace_id,
                        $this->order->id
                    );
                } catch (ValidationException $e) {
                    $this->addError('newItemId', $e->errors()['slot'][0] ?? 'Это время уже занято следующей записью. Услугу добавить нельзя.');

                    return;
                }
            }
        }

        OrderItem::create([
            'order_id' => $this->order->id,
            'type' => $this->newItemType,
            'part_id' => $this->newItemType === 'part' ? $this->newItemId : null,
            'service_id' => $this->newItemType === 'service' ? $this->newItemId : null,
            'quantity' => $this->newItemQty,
            'price' => $price,
        ]);

        if ($service) {
            $this->syncDeadlineFromItems();
        }

        $this->reset(['newItemId', 'newItemQty']);
        $this->newItemQty = 1;
        $this->recalculateTotal();
        session()->flash('item_message', 'Позиция добавлена в заказ.');
    }

    public function removeItem(int $itemId): void
    {
        abort_unless(Auth::user()->isAdmin() || Auth::user()->isManager(), 403);

        OrderItem::where('id', $itemId)->where('order_id', $this->order->id)->delete();
        $this->syncDeadlineFromItems();
        $this->recalculateTotal();
        session()->flash('item_message', 'Позиция удалена.');
    }

    protected function syncDeadlineFromItems(): void
    {
        if (! $this->order->ordered_at) {
            return;
        }

        $duration = $this->order->items()
            ->where('type', 'service')
            ->with('service')
            ->get()
            ->sum(fn ($item) => ($item->service?->duration_minutes ?? 60) * (int) $item->quantity);

        $this->order->update([
            'deadline' => $this->order->ordered_at->copy()->addMinutes(max(30, (int) $duration)),
        ]);
        $this->order->refresh();
    }

    protected function recalculateTotal(): void
    {
        $this->order->load(['items', 'client', 'promoCode']);
        $this->order->recalculateTotals();
        $this->order->refresh();
        $this->loadOrder($this->order->id);
    }

    public function payFromWallet(): void
    {
        $user = Auth::user();
        if (! $user?->isClient() || $this->isNew || ! $this->order || $this->order->user_id !== $user->id) {
            abort(403);
        }

        if ($this->order->status === Order::STATUS_CANCELLED) {
            session()->flash('payment_message', 'Нельзя оплатить отменённый заказ.');
            return;
        }

        $this->order->load('payments');
        $due = $this->dueAmount;

        if ($due <= 0) {
            session()->flash('payment_message', 'Заказ уже полностью оплачен.');
            return;
        }

        if (! $user->canAfford($due)) {
            session()->flash('payment_message', 'Недостаточно средств на балансе (нужно '.number_format($due, 2, '.', ' ').' ₽).');
            return;
        }

        DB::transaction(function () use ($user, $due) {
            if (! $user->withdrawAmount($due)) {
                throw new \RuntimeException('Не удалось списать средства.');
            }

            Payment::create([
                'order_id' => $this->order->id,
                'user_id' => $user->id,
                'paid_at' => now(),
                'amount' => $due,
                'method' => 'wallet',
            ]);
        });

        $this->afterPayment('Оплата с кошелька выполнена: '.number_format($due, 2, '.', ' ').' ₽.');
    }

    public function recordPayment(string $method = 'cash'): void
    {
        abort_unless(Auth::user()->isAdmin() || Auth::user()->isManager(), 403);
        abort_if($this->isNew, 403);

        if ($this->order->status === Order::STATUS_CANCELLED) {
            session()->flash('payment_message', 'Нельзя принять оплату по отменённому заказу.');
            return;
        }

        $due = $this->dueAmount;
        if ($due <= 0) {
            session()->flash('payment_message', 'Заказ уже оплачен.');
            return;
        }

        Payment::create([
            'order_id' => $this->order->id,
            'user_id' => Auth::id(),
            'paid_at' => now(),
            'amount' => $due,
            'method' => in_array($method, ['cash', 'card', 'wallet'], true) ? $method : 'cash',
        ]);

        $this->afterPayment('Оплата принята: '.number_format($due, 2, '.', ' ').' ₽.');
    }

    protected function afterPayment(string $message): void
    {
        $this->order->load('payments');
        if ($this->order->isFullyPaid()) {
            $this->order->update(['paid_at' => now()]);
            if ($this->order->status === Order::STATUS_READY) {
                $this->order->update(['status' => Order::STATUS_COMPLETED, 'completed_at' => now()]);
            }
        }
        $this->loadOrder($this->order->id);
        session()->flash('payment_message', $message);
    }

    public function askPayment(string $method): void
    {
        if (! in_array($method, ['cash', 'card', 'wallet'], true)) {
            return;
        }

        if (! $this->order || $this->order->status === Order::STATUS_CANCELLED) {
            session()->flash('payment_message', 'Нельзя принять оплату по отменённому заказу.');
            return;
        }

        if ($this->dueAmount <= 0) {
            session()->flash('payment_message', 'Заказ уже оплачен.');
            return;
        }

        if ($method === 'wallet') {
            $user = Auth::user();
            if (! $user?->isClient() || $this->isNew || ! $this->order || $this->order->user_id !== $user->id) {
                abort(403);
            }
        } elseif (! Auth::user()->isAdmin() && ! Auth::user()->isManager()) {
            abort(403);
        }

        $this->pendingPaymentMethod = $method;
        $this->showPaymentModal = true;
    }

    public function cancelPaymentModal(): void
    {
        $this->showPaymentModal = false;
        $this->pendingPaymentMethod = 'cash';
    }

    public function confirmPaymentModal(): void
    {
        $method = $this->pendingPaymentMethod;
        $this->showPaymentModal = false;

        if ($method === 'wallet') {
            $this->payFromWallet();
        } else {
            $this->recordPayment($method);
        }

        $this->pendingPaymentMethod = 'cash';
    }
}; ?>

<div>
    @php $user = Auth::user(); @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('orders.index') }}" class="chip hover:bg-stone-50">← Все заказы</a>
        @if(!$isNew)
            <span class="badge {{ Order::statusColor($order->status) }}">{{ Order::statusLabel($order->status) }}</span>
        @endif
    </div>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">{{ $isNew ? 'Новая запись' : 'Заказ' }}</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">{{ $isNew ? 'Создание заказа' : 'Заказ #'.$order->id }}</h1>
            @if(!$isNew)
                <p class="mt-1 muted">{{ $order->client?->full_name }} · {{ $order->car?->brand }} {{ $order->car?->model }}</p>
            @endif
        </div>
        @if(!$isNew)
            <div class="text-right">
                @if($order->status === \App\Models\Order::STATUS_CANCELLED)
                    <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Заказ</div>
                    <div class="text-2xl font-extrabold text-rose-600">Отменён</div>
                @else
                    <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">К оплате</div>
                    <div class="text-2xl font-extrabold {{ $this->dueAmount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format($this->dueAmount, 2, '.', ' ') }} ₽</div>
                @endif
            </div>
        @endif
    </div>

    @if (session()->has('message'))
        <div class="mb-4 alert-success">{{ session('message') }}</div>
    @endif
    @if (session()->has('item_message'))
        <div class="mb-4 alert-info">{{ session('item_message') }}</div>
    @endif
    @if (session()->has('payment_message'))
        <div class="mb-4 {{ str_contains(session('payment_message'), 'выполнена') || str_contains(session('payment_message'), 'принята') ? 'alert-success' : 'alert-info' }}">{{ session('payment_message') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Информация --}}
        <div class="card card-pad {{ $isNew ? 'xl:col-span-2' : 'xl:col-span-1' }} h-fit">
            <h2 class="section-title">Информация о заказе</h2>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="label">Клиент</label>
                    <select wire:model.live="user_id" @disabled($user->isClient() || $user->isMechanic()) class="field disabled:bg-stone-100">
                        <option value="">-- Выберите клиента --</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->full_name }} · {{ $client->email }}</option>
                        @endforeach
                    </select>
                    @error('user_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="label">Автомобиль</label>
                    <select wire:model="car_id" @disabled($user->isClient() || $user->isMechanic()) class="field disabled:bg-stone-100">
                        <option value="">-- Выберите авто --</option>
                        @foreach($cars as $car)
                            <option value="{{ $car->id }}">{{ $car->brand }} {{ $car->model }} ({{ $car->license_plate }})</option>
                        @endforeach
                    </select>
                    @error('car_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Дата заезда</label>
                        <input type="datetime-local" wire:model="ordered_at" @disabled($user->isClient() || $user->isMechanic()) class="field disabled:bg-stone-100">
                        @error('ordered_at')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Окончание работ</label>
                        <input type="datetime-local" wire:model="deadline" @disabled($user->isClient() || $user->isMechanic()) class="field disabled:bg-stone-100">
                        @error('deadline')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="label">Мастер</label>
                    <select wire:model="employee_id" @disabled($user->isClient() || $user->isMechanic()) class="field disabled:bg-stone-100">
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->full_name }} @if($employee->staff_role)· {{ $employee->staff_role === 'mechanic' ? 'механик' : 'менеджер' }}@endif</option>
                        @endforeach
                    </select>
                    @error('employee_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="label">Бокс</label>
                    <select wire:model="workplace_id" @disabled($user->isClient() || $user->isMechanic()) class="field disabled:bg-stone-100">
                        <option value="">— не назначен —</option>
                        @foreach($workplaces as $wp)
                            <option value="{{ $wp->id }}">{{ $wp->room?->branch?->name }} · {{ $wp->room?->name }} · {{ $wp->name }}</option>
                        @endforeach
                    </select>
                    @error('workplace_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Статус</label>
                        <select wire:model="status" @disabled($user->isClient()) class="field disabled:bg-stone-100">
                            @if($user->isMechanic())
                                <option value="in_progress">В работе</option>
                                <option value="ready">Готов</option>
                            @else
                                @foreach(Order::statusLabels() as $key => $meta)
                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                @endforeach
                            @endif
                        </select>
                        @error('status')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Оплата</label>
                        <select wire:model="payment_method" @disabled($user->isClient() || $user->isMechanic()) class="field disabled:bg-stone-100">
                            <option value="cash">На месте</option>
                            <option value="online">Онлайн / кошелёк</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="label">Жалоба / что беспокоит</label>
                    <textarea wire:model="complaint" rows="3" @disabled($user->isClient()) class="field disabled:bg-stone-100" placeholder="Например: скрип тормозов, замена правой передней покрышки"></textarea>
                    @error('complaint')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                @if($user->isAdmin() || $user->isManager())
                    <div>
                        <label class="label">Филиал (по боксу)</label>
                        <div class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm font-semibold text-stone-700">{{ $order?->branch?->name ?? 'Определится по выбранному боксу' }}</div>
                    </div>
                @endif

                @if(!$user->isClient())
                    <button type="button" wire:click="saveOrder" class="w-full rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">
                        {{ $isNew ? 'Создать заказ' : 'Сохранить изменения' }}
                    </button>
                @endif

                @if(!$isNew)
                    <div class="rounded-xl bg-stone-50 p-3 text-xs text-stone-500 ring-1 ring-stone-100">
                        <div class="flex justify-between"><span>Запись</span><span class="font-semibold text-stone-700">{{ $order->ordered_at?->format('d.m.Y H:i') }}–{{ $order->deadline?->format('H:i') }}</span></div>
                        <div class="mt-1 flex justify-between"><span>Перерыв на бокс</span><span class="font-semibold text-stone-700">{{ $order->buffer_minutes }} мин</span></div>
                        <div class="mt-1 flex justify-between"><span>Бокс</span><span class="font-semibold text-stone-700">{{ $order->workplace?->name ?? 'не назначен' }}</span></div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Чек --}}
        <div class="space-y-6 {{ $isNew ? 'xl:col-span-1' : 'xl:col-span-2' }}">
            @if($isNew)
                <div class="card card-pad">
                    <h2 class="section-title">Что дальше?</h2>
                    <p class="mt-2 text-sm leading-relaxed text-stone-600">После создания заказа добавьте в него услуги и запчасти, назначьте мастера и бокс. Оплата принимается в карточке заказа.</p>
                    <div class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center gap-2 text-stone-500"><x-icon name="check" class="h-4 w-4 text-teal-600" /> Заказ появится у менеджера и администратора</div>
                        <div class="flex items-center gap-2 text-stone-500"><x-icon name="check" class="h-4 w-4 text-teal-600" /> Мастер увидит назначенную запись</div>
                        <div class="flex items-center gap-2 text-stone-500"><x-icon name="check" class="h-4 w-4 text-teal-600" /> Клиент сможет оплатить из кошелька</div>
                    </div>
                </div>
            @else
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 p-5">
                        <div>
                            <h2 class="section-title">Состав заказа</h2>
                            <p class="text-xs text-stone-400">Цены зафиксированы на момент оформления</p>
                        </div>
                        <div class="text-right">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Итого</div>
                            <div class="text-2xl font-extrabold text-teal-800">{{ number_format($total_amount, 2, '.', ' ') }} ₽</div>
                        </div>
                    </div>

                    @if($user->isAdmin() || $user->isManager())
                        <div class="border-b border-stone-100 bg-stone-50/60 p-5">
                            <h3 class="text-sm font-bold text-stone-800">Добавить позицию</h3>
                            <div class="mt-2 flex flex-wrap items-end gap-3">
                                <div>
                                    <label class="label">Тип</label>
                                    <select wire:model.live="newItemType" class="field">
                                        <option value="part">Запчасть</option>
                                        <option value="service">Услуга</option>
                                    </select>
                                </div>
                                <div class="min-w-[220px] flex-1">
                                    <label class="label">Наименование</label>
                                    <select wire:model="newItemId" class="field">
                                        <option value="">-- выберите --</option>
                                        @if($newItemType === 'part')
                                            @foreach($availableParts as $part)
                                                <option value="{{ $part->id }}">{{ $part->name }} · {{ number_format($part->retail_price, 0, '.', ' ') }} ₽</option>
                                            @endforeach
                                        @else
                                            @foreach($availableServices as $service)
                                                <option value="{{ $service->id }}">{{ $service->name }} · {{ number_format($service->price, 0, '.', ' ') }} ₽</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @error('newItemId')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div class="w-24">
                                    <label class="label">Кол-во</label>
                                    <input type="number" min="1" wire:model="newItemQty" class="field text-center">
                                </div>
                                <button type="button" wire:click="addItem" class="rounded-xl bg-stone-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-900">+ В чек</button>
                            </div>
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="table-modern">
                            <thead><tr><th>Наименование</th><th>Тип</th><th class="text-center">Кол-во</th><th class="text-right">Цена</th><th class="text-right">Сумма</th>@if($user->isAdmin() || $user->isManager())<th></th>@endif</tr></thead>
                            <tbody>
                                @forelse($order->items as $item)
                                    <tr>
                                        <td>
                                            <div class="font-medium text-stone-900">{{ $item->type === 'part' ? $item->part?->name : $item->service?->name }}</div>
                                            @if($item->is_client_supplied)
                                                <span class="badge mt-1 bg-sky-100 text-sky-800">Запчасть клиента</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $item->type === 'part' ? 'bg-blue-100 text-blue-800' : 'bg-violet-100 text-violet-800' }}">{{ $item->type === 'part' ? 'Запчасть' : 'Услуга' }}</span>
                                        </td>
                                        <td class="text-center text-sm">{{ $item->quantity }}</td>
                                        <td class="text-right text-sm text-stone-500">{{ number_format($item->price, 2, '.', ' ') }} ₽</td>
                                        <td class="text-right text-sm font-bold">{{ number_format($item->price * $item->quantity, 2, '.', ' ') }} ₽</td>
                                        @if($user->isAdmin() || $user->isManager())
                                            <td class="text-right"><button wire:click="removeItem({{ $item->id }})" class="text-rose-400 hover:text-rose-600"><x-icon name="trash" class="h-4 w-4" /></button></td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="py-8 text-center text-stone-400">В заказе пока нет позиций</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 gap-6 border-t border-stone-100 p-5 md:grid-cols-2">
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between"><span class="text-stone-500">Подытог</span><span class="font-semibold">{{ number_format($subtotal_amount, 2, '.', ' ') }} ₽</span></div>
                            @if($discount_amount > 0)
                                <div class="flex justify-between text-teal-700"><span>Скидка клиента {{ $discount_percent }}%</span><span>−{{ number_format($discount_amount, 2, '.', ' ') }} ₽</span></div>
                            @endif
                            @if($promo_discount > 0)
                                <div class="flex justify-between text-amber-700"><span>Промокод {{ $order->promoCode?->code }}</span><span>−{{ number_format($promo_discount, 2, '.', ' ') }} ₽</span></div>
                            @endif
                            <div class="flex justify-between border-t border-stone-100 pt-2 text-base font-extrabold"><span>Итого</span><span class="text-teal-800">{{ number_format($total_amount, 2, '.', ' ') }} ₽</span></div>
                            <div class="flex justify-between text-sm"><span class="text-stone-500">Оплачено</span><span class="font-semibold text-emerald-700">{{ number_format($this->paidAmount, 2, '.', ' ') }} ₽</span></div>
                            <div class="flex justify-between text-sm"><span class="text-stone-500">К оплате</span><span class="font-bold text-amber-700">{{ number_format($this->dueAmount, 2, '.', ' ') }} ₽</span></div>
                        </div>

                        <div class="space-y-2">
                            @if($order->status === \App\Models\Order::STATUS_CANCELLED)
                                <div class="rounded-xl bg-rose-50 p-3 text-center text-sm font-semibold text-rose-800 ring-1 ring-rose-100">Заказ отменён. Приём оплаты недоступен.</div>
                            @endif

                            @if($user->isClient() && $this->dueAmount > 0 && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                                @if($user->canAfford($this->dueAmount))
                                    <button type="button" wire:click="askPayment('wallet')" class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">
                                        <x-icon name="wallet" class="h-4 w-4" /> Оплатить с кошелька
                                    </button>
                                @else
                                    <div class="alert-info text-xs">Недостаточно средств: нужно {{ number_format($this->dueAmount, 0, '.', ' ') }} ₽. <a href="{{ route('wallet.index', ['amount' => $this->dueAmount]) }}" class="font-bold underline">Пополнить</a></div>
                                @endif
                            @endif

                            @if(($user->isAdmin() || $user->isManager()) && $this->dueAmount > 0 && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                                <button type="button" wire:click="askPayment('cash')" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                                    <x-icon name="cash" class="h-4 w-4" /> Принять наличные
                                </button>
                                <button type="button" wire:click="askPayment('card')" class="flex w-full items-center justify-center gap-2 rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50">
                                    <x-icon name="credit-card" class="h-4 w-4" /> Принять картой
                                </button>
                            @endif

                            @if($this->dueAmount <= 0 && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                                <div class="rounded-xl bg-emerald-50 p-3 text-center text-sm font-semibold text-emerald-800 ring-1 ring-emerald-100">Заказ полностью оплачен</div>
                            @endif

                            <div class="text-xs text-stone-400">
                                Способ оплаты по заказу: {{ $payment_method === 'online' ? 'онлайн / кошелёк' : 'на месте' }}.
                            </div>
                        </div>
                    </div>

                </div>
            @endif
        </div>
    </div>

    @if($showPaymentModal)
        @php
            $methodLabel = match ($pendingPaymentMethod) {
                'cash' => 'наличными',
                'card' => 'картой',
                'wallet' => 'с кошелька',
                default => 'оплата',
            };
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-stone-900/50 backdrop-blur-sm" wire:click="cancelPaymentModal"></div>
            <div class="relative w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="relative bg-gradient-to-br from-teal-800 to-emerald-900 p-6 text-white">
                    <div class="absolute -right-8 -top-8 h-28 w-28 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="relative flex items-start gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/20">
                            <x-icon :name="$pendingPaymentMethod === 'wallet' ? 'wallet' : ($pendingPaymentMethod === 'card' ? 'credit-card' : 'cash')" class="h-5 w-5" />
                        </span>
                        <div>
                            <h3 class="text-lg font-extrabold">Подтвердите оплату</h3>
                            <p class="text-xs text-teal-100/80">Заказ #{{ $order?->id }} · оплата {{ $methodLabel }}</p>
                        </div>
                    </div>
                    <div class="relative mt-5 text-3xl font-extrabold tracking-tight">{{ number_format($this->dueAmount, 2, '.', ' ') }} ₽</div>
                    <div class="relative mt-1 text-[11px] text-teal-100/70">К списанию: остаток по заказу</div>
                </div>
                <div class="p-5">
                    <p class="text-sm leading-relaxed text-stone-600">
                        @if($pendingPaymentMethod === 'wallet')
                            Сумма будет списана с вашего кошелька в автосервисе.
                        @else
                            Подтвердите приём оплаты {{ $methodLabel }}. Заказ будет отмечен как оплаченный.
                        @endif
                    </p>
                    <div class="mt-5 flex gap-3">
                        <button type="button" wire:click="cancelPaymentModal" class="flex-1 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50">Отмена</button>
                        <button type="button" wire:click="confirmPaymentModal" class="flex-1 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Подтвердить</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
