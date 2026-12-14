<?php

use App\Livewire\Concerns\WithCompleteOrderConfirmation;
use App\Livewire\Concerns\WithDeleteConfirmation;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithCompleteOrderConfirmation;
    use WithDeleteConfirmation;
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setFilter(string $status): void
    {
        $this->filterStatus = $status;
        $this->resetPage();
    }

    public function with(): array
    {
        $user = Auth::user();
        $query = Order::with(['client', 'car', 'employee', 'branch', 'items', 'payments']);

        if ($user?->isClient()) {
            $query->where('user_id', $user->id);
        } elseif ($user?->isMechanic()) {
            $query->where('employee_id', $user->id);
        }

        if ($this->filterStatus !== '') {
            $query->where('status', $this->filterStatus);
        }

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('id', 'like', "%{$this->search}%")
                    ->orWhereHas('client', fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('surname', 'like', "%{$this->search}%"))
                    ->orWhereHas('car', fn ($q) => $q->where('license_plate', 'like', "%{$this->search}%"))
                    ->orWhereHas('employee', fn ($q) => $q->where('name', 'like', "%{$this->search}%"));
            });
        }

        return [
            'orders' => $query->latest('ordered_at')->paginate(10),
            'statuses' => Order::statusLabels(),
            'user' => $user,
        ];
    }

    public function changeStatus(int $id, string $newStatus): void
    {
        $user = Auth::user();
        $order = Order::with('payments')->findOrFail($id);

        if ($user?->isClient()) {
            abort(403);
        }

        if ($user?->isMechanic()) {
            if ($order->employee_id !== $user->id) {
                abort(403);
            }
            if (! in_array($newStatus, [Order::STATUS_IN_PROGRESS, Order::STATUS_READY], true)) {
                session()->flash('order_error', 'Механик может только начать работу или отметить заказ готовым.');
                return;
            }
        }

        if ($newStatus === Order::STATUS_COMPLETED && ! $order->isFullyPaid()) {
            session()->flash('order_error', 'Нельзя завершить заказ #'.$order->id.': он ещё не оплачен. Сначала примите оплату.');
            return;
        }

        $data = ['status' => $newStatus];
        if ($newStatus === Order::STATUS_COMPLETED) {
            $data['completed_at'] = now();
        }

        $order->update($data);
        session()->flash('message', 'Статус заказа #'.$order->id.' обновлён.');
    }

    public function deleteOrder(int $id): void
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403);
        }

        Order::findOrFail($id)->delete();
        session()->flash('message', 'Заказ удалён.');
    }

    public function delete(int $id): void
    {
        $this->deleteOrder($id);
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Работа</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Заказы</h1>
            <p class="mt-1 muted">
                @if($user->isClient()) Ваши записи и заказы.
                @elseif($user->isMechanic()) Заказы, назначенные на вас.
                @else Все записи сервиса, оплаты и статусы.
                @endif
            </p>
        </div>
        @if($user->isAdmin() || $user->isManager())
            <a href="{{ route('orders.detail', ['id' => 'new']) }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800">
                <x-icon name="plus" class="h-4 w-4" /> Создать заказ
            </a>
        @endif
    </div>

    @if (session()->has('order_error'))
        <div class="mb-5 alert-error">{{ session('order_error') }}</div>
    @endif

    <div class="card overflow-hidden">
        <div class="flex flex-col gap-4 border-b border-stone-100 p-4 md:flex-row md:items-center md:justify-between">
            <div class="flex w-full gap-2 overflow-x-auto pb-1 md:w-auto md:pb-0">
                <button wire:click="setFilter('')" class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold {{ $filterStatus === '' ? 'bg-stone-800 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:bg-stone-50' }}">Все</button>
                @foreach($statuses as $key => $status)
                    <button wire:click="setFilter('{{ $key }}')" class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold {{ $filterStatus === $key ? 'bg-teal-700 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:bg-stone-50' }}">{{ $status['label'] }}</button>
                @endforeach
            </div>
            <div class="relative w-full md:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-stone-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="№, клиент, мастер, номер…" class="field pl-9">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Заказ</th>
                        <th>Клиент / авто</th>
                        <th>Запись</th>
                        <th>Мастер / филиал</th>
                        <th>Статус</th>
                        <th>Оплата</th>
                        <th class="text-right">Итого</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <div class="font-bold text-stone-900">#{{ $order->id }}</div>
                                <div class="text-[11px] text-stone-400">{{ $order->created_at->format('d.m.Y') }}</div>
                            </td>
                            <td>
                                <div class="text-sm font-semibold text-stone-800">{{ $order->client?->full_name ?? $order->client?->name ?? 'Неизвестен' }}</div>
                                <div class="text-[11px] text-stone-500">{{ $order->car?->brand }} {{ $order->car?->model }} · {{ $order->car?->license_plate ?? 'б/н' }}</div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="text-sm font-medium text-stone-700">{{ $order->ordered_at?->format('d.m.Y') }}</div>
                                <div class="text-[11px] text-stone-400">{{ $order->ordered_at?->format('H:i') }}@if($order->deadline)–{{ $order->deadline->format('H:i') }}@endif</div>
                            </td>
                            <td>
                                <div class="text-sm text-stone-700">{{ $order->employee?->full_name ?? '—' }}</div>
                                <div class="text-[11px] text-stone-400">{{ $order->branch?->name ?? 'Филиал не указан' }}</div>
                            </td>
                            <td><span class="badge {{ $statuses[$order->status]['color'] ?? 'bg-stone-100 text-stone-600' }}">{{ $statuses[$order->status]['label'] ?? $order->status }}</span></td>
                            <td>
                                <span class="badge {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($order->payment_status === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                    {{ Order::paymentStatusLabel($order->payment_status) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-right font-bold text-stone-900">{{ number_format($order->total_amount, 0, '.', ' ') }} ₽</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('orders.detail', $order->id) }}" class="text-xs font-semibold text-teal-700 hover:underline">Открыть</a>

                                @if($user->isMechanic() && $order->employee_id === $user->id)
                                    @if(in_array($order->status, ['new', 'accepted']))
                                        <button wire:click="changeStatus({{ $order->id }}, 'in_progress')" class="ml-3 text-xs font-semibold text-amber-700 hover:underline">В работу</button>
                                    @elseif($order->status === 'in_progress')
                                        <button wire:click="changeStatus({{ $order->id }}, 'ready')" class="ml-3 text-xs font-semibold text-violet-700 hover:underline">Готово</button>
                                    @endif
                                @elseif($user->isAdmin() || $user->isManager())
                                    @if($order->status === 'new')
                                        <button wire:click="changeStatus({{ $order->id }}, 'accepted')" class="ml-3 text-xs font-semibold text-sky-700 hover:underline">Принять</button>
                                    @elseif($order->status === 'accepted')
                                        <button wire:click="changeStatus({{ $order->id }}, 'in_progress')" class="ml-3 text-xs font-semibold text-amber-700 hover:underline">В работу</button>
                                    @elseif($order->status === 'in_progress')
                                        <button wire:click="changeStatus({{ $order->id }}, 'ready')" class="ml-3 text-xs font-semibold text-violet-700 hover:underline">Готов</button>
                                    @elseif($order->status === 'ready')
                                        <button wire:click="askCompleteOrder({{ $order->id }}, @js('заказ #'.$order->id))" class="ml-3 text-xs font-semibold text-emerald-700 hover:underline">Завершить</button>
                                    @endif
                                    @if($user->isAdmin())
                                        <button wire:click="askDelete({{ $order->id }}, @js('заказ #'.$order->id))" class="ml-3 text-xs font-semibold text-rose-500 hover:underline">Удалить</button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-12 text-center text-stone-400">Заказов пока нет</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $orders->links() }}</div>
    </div>

    @include('livewire.partials.complete-order-modal')
    @include('livewire.partials.delete-modal')
</div>
