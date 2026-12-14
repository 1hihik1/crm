<?php

use App\Models\Car;
use App\Models\Order;
use App\Models\Recommendation;
use App\Notifications\RecommendationAdded;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;

new class extends Component
{
    public int $carId;
    public ?Car $car = null;

    public string $category = 'check';
    public string $title = '';
    public string $body = '';
    public ?int $order_id = null;

    public function mount(int $id): void
    {
        $user = Auth::user();
        $car = Car::with('owner')->findOrFail($id);

        $allowed = $user->isAdmin()
            || $user->isMechanic()
            || ($user->isClient() && $car->user_id === $user->id);

        abort_unless($allowed, 403);

        $this->carId = $id;
        $this->car = $car;

        if ($user->isClient()) {
            $user->unreadNotifications()
                ->get()
                ->filter(fn ($notification) => (int) ($notification->data['car_id'] ?? 0) === $car->id)
                ->markAsRead();
        }
    }

    public function canAddRecommendation(): bool
    {
        $user = Auth::user();

        return $user->isAdmin() || $user->isMechanic();
    }

    public function addRecommendation(): void
    {
        abort_unless($this->canAddRecommendation(), 403);

        $this->validate([
            'category' => 'required|in:'.implode(',', array_keys(Recommendation::CATEGORIES)),
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:3000',
            'order_id' => 'nullable|exists:orders,id',
        ]);

        $recommendation = Recommendation::create([
            'car_id' => $this->carId,
            'order_id' => $this->order_id,
            'user_id' => Auth::id(),
            'category' => $this->category,
            'title' => $this->title,
            'body' => $this->body,
        ]);

        if ($this->car?->owner) {
            $this->car->owner->notify(new RecommendationAdded($recommendation));
        }

        $this->reset(['title', 'body', 'order_id']);
        $this->category = 'check';
        session()->flash('car_message', 'Рекомендация добавлена, клиент получил уведомление.');
    }

    public function deleteRecommendation(int $id): void
    {
        abort_unless($this->canAddRecommendation(), 403);

        Recommendation::where('car_id', $this->carId)->findOrFail($id)->delete();
        session()->flash('car_message', 'Рекомендация удалена.');
    }

    public function with(): array
    {
        return [
            'recommendations' => Recommendation::with('author')
                ->where('car_id', $this->carId)
                ->latest()
                ->get(),
            'orders' => Order::with(['items.service', 'branch', 'employee'])
                ->where('car_id', $this->carId)
                ->latest('ordered_at')
                ->limit(8)
                ->get(),
            'imageUrl' => $this->car?->image_path ? Storage::url($this->car->image_path) : null,
            'categories' => Recommendation::CATEGORIES,
        ];
    }
}; ?>

@php
    $iconFor = fn (string $category) => match ($category) {
        'oil' => 'oil',
        'tires' => 'tire',
        'brakes' => 'brake',
        'engine' => 'engine',
        default => 'check',
    };
@endphp

<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('cars.index') }}" class="chip hover:bg-stone-50">← Все автомобили</a>
        @if(Auth::user()->isClient())
            <span class="badge bg-teal-100 text-teal-800">Мой автомобиль</span>
        @else
            <span class="badge bg-stone-100 text-stone-600">Карточка клиента</span>
        @endif
    </div>

    @if (session()->has('car_message'))
        <div class="mb-5 alert-success">{{ session('car_message') }}</div>
    @endif

    <div class="card overflow-hidden">
        <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-[320px_1fr]">
            <div class="overflow-hidden rounded-2xl border border-stone-200 bg-stone-50">
                @if($imageUrl)
                    <img src="{{ $imageUrl }}" alt="{{ $car->title }}" class="h-56 w-full object-cover">
                @else
                    <div class="flex h-56 flex-col items-center justify-center gap-2 text-stone-300">
                        <x-icon name="car" class="h-16 w-16" />
                        <span class="text-xs font-semibold">Фото автомобиля не загружено</span>
                    </div>
                @endif
            </div>

            <div>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-extrabold text-stone-900">{{ $car->brand }} {{ $car->model }}</h1>
                        <p class="mt-1 text-sm text-stone-500">{{ $car->year }} · {{ $car->license_plate ?: 'без госномера' }}</p>
                    </div>
                    <div class="rounded-xl bg-stone-50 px-4 py-2 text-right ring-1 ring-stone-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-stone-400">VIN</div>
                        <div class="mt-0.5 font-mono text-sm font-bold text-stone-800">{{ $car->vin }}</div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="chip"><x-icon name="user" class="h-3.5 w-3.5" /> {{ $car->owner?->full_name ?? 'Владелец не указан' }}</span>
                    <span class="chip"><x-icon name="phone" class="h-3.5 w-3.5" /> {{ $car->owner?->phone ?? 'телефон не указан' }}</span>
                    <span class="chip"><x-icon name="clipboard" class="h-3.5 w-3.5" /> {{ $orders->count() }} записей в истории</span>
                </div>

                @if($orders->isNotEmpty())
                    <div class="mt-5 rounded-xl bg-amber-50 p-4 ring-1 ring-amber-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Последняя жалоба клиента</div>
                        <p class="mt-1 text-sm font-medium text-amber-900">{{ $orders->first()->complaint ?: 'Жалоба не указана при оформлении.' }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            <div class="card card-pad">
                <div class="flex items-center justify-between">
                    <h2 class="section-title">Рекомендации механиков</h2>
                    <span class="badge bg-stone-100 text-stone-600">{{ $recommendations->count() }}</span>
                </div>
                <p class="mt-1 muted">Что стоит проверить или сделать в следующий раз.</p>

                <div class="mt-4 space-y-3">
                    @forelse($recommendations as $recommendation)
                        <div class="rounded-2xl border border-stone-200 p-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
                                    <x-icon :name="$iconFor($recommendation->category)" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-stone-900">{{ $recommendation->title }}</span>
                                        <span class="badge bg-stone-100 text-stone-600">{{ $recommendation->category_label }}</span>
                                    </div>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-stone-600">{{ $recommendation->body }}</p>
                                    <div class="mt-2 text-[11px] text-stone-400">
                                        {{ $recommendation->author?->full_name ?? 'Механик' }} · {{ $recommendation->created_at->format('d.m.Y H:i') }}
                                        @if($recommendation->order_id) · заказ #{{ $recommendation->order_id }} @endif
                                    </div>
                                </div>
                                @if($this->canAddRecommendation())
                                    <button type="button" wire:click="deleteRecommendation({{ $recommendation->id }})" wire:confirm="Удалить рекомендацию?" class="rounded-lg p-1.5 text-stone-400 hover:bg-rose-50 hover:text-rose-600">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-stone-200 py-8 text-center text-sm text-stone-400">Рекомендаций пока нет</div>
                    @endforelse
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="section-title">История обслуживания</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>Дата</th><th>Услуги</th><th>Мастер</th><th>Статус</th></tr></thead>
                        <tbody>
                            @forelse($orders as $order)
                                <tr>
                                    <td class="whitespace-nowrap text-stone-500">{{ $order->ordered_at?->format('d.m.Y') }}</td>
                                    <td class="text-stone-700">{{ $order->items->where('type', 'service')->map(fn ($i) => $i->service?->name)->filter()->join(', ') ?: '—' }}</td>
                                    <td class="text-stone-600">{{ $order->employee?->name ?? '—' }}</td>
                                    <td><span class="badge {{ \App\Models\Order::statusColor($order->status) }}">{{ \App\Models\Order::statusLabel($order->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-stone-400">Записей ещё не было</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <aside class="space-y-6">
            @if($this->canAddRecommendation())
                <div class="card card-pad">
                    <h2 class="section-title">Добавить рекомендацию</h2>
                    <p class="mt-1 muted">Клиент получит уведомление в своём кабинете.</p>

                    <div class="mt-4 space-y-3">
                        <div>
                            <label class="label">Связанная запись</label>
                            <select wire:model="order_id" class="field">
                                <option value="">Без привязки к заказу</option>
                                @foreach($orders as $order)
                                    <option value="{{ $order->id }}">#{{ $order->id }} · {{ $order->ordered_at?->format('d.m.Y') }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Категория</label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($categories as $key => $meta)
                                    <button type="button" wire:click="$set('category', '{{ $key }}')"
                                            class="flex items-center gap-2 rounded-xl border px-2.5 py-2 text-left text-xs font-semibold {{ $category === $key ? 'border-teal-600 bg-teal-50 text-teal-800' : 'border-stone-200 text-stone-600 hover:border-teal-300' }}">
                                        <x-icon :name="$iconFor($key)" class="h-4 w-4" /> {{ $meta['label'] }}
                                    </button>
                                @endforeach
                            </div>
                            @error('category')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Короткий заголовок</label>
                            <input wire:model="title" class="field" placeholder="Заменить масло через 10 000 км">
                            @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Текст рекомендации</label>
                            <textarea wire:model="body" rows="4" class="field" placeholder="Что проверить, когда и почему..."></textarea>
                            @error('body')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="button" wire:click="addRecommendation" class="w-full rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Сохранить рекомендацию</button>
                    </div>
                </div>
            @else
                <div class="card card-pad">
                    <h2 class="section-title">Совет по обслуживанию</h2>
                    <p class="mt-2 text-sm leading-relaxed text-stone-600">Следуйте рекомендациям механиков: они появляются здесь после каждого визита и дублируются уведомлением в кабинете.</p>
                    <div class="mt-4 flex items-center gap-3 rounded-xl bg-teal-50 p-3 text-sm text-teal-800 ring-1 ring-teal-100">
                        <x-icon name="shield" class="h-5 w-5 shrink-0" />
                        Регулярное ТО продлевает ресурс двигателя и тормозной системы.
                    </div>
                </div>
            @endif
        </aside>
    </div>
</div>
