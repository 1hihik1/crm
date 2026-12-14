<?php

use App\Models\PromoCode;
use App\Models\Service;
use App\Models\User;
use App\Livewire\Concerns\WithDeleteConfirmation;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component
{
    use WithDeleteConfirmation;

    public ?int $promo_id = null;
    public bool $isEditMode = false;

    public string $code = '';
    public string $title = '';
    public string $description = '';
    public string $type = 'percent';
    public string $value = '';
    public string $service_category = '';
    public string $min_amount = '0';
    public string $max_discount = '';
    public string $usage_limit = '';
    public string $expires_at = '';
    public bool $is_active = true;

    public ?int $assignPromoId = null;
    public ?int $assignUserId = null;

    protected function rules(): array
    {
        return [
            'code' => 'required|string|max:40|unique:promo_codes,code,'.$this->promo_id,
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'type' => 'required|in:percent,fixed',
            'value' => 'required|numeric|min:0.01',
            'service_category' => 'nullable|string|max:50',
            'min_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
            'is_active' => 'boolean',
        ];
    }

    public function store(): void
    {
        $this->validate();

        if ($this->type === 'percent' && (float) $this->value > 100) {
            $this->addError('value', 'Процент скидки не может быть больше 100.');
            return;
        }

        PromoCode::updateOrCreate(['id' => $this->promo_id], [
            'code' => strtoupper(trim($this->code)),
            'title' => $this->title,
            'description' => $this->description ?: null,
            'type' => $this->type,
            'value' => $this->value,
            'service_category' => $this->service_category ?: null,
            'min_amount' => $this->min_amount === '' ? 0 : $this->min_amount,
            'max_discount' => $this->max_discount === '' ? null : $this->max_discount,
            'usage_limit' => $this->usage_limit === '' ? null : $this->usage_limit,
            'expires_at' => $this->expires_at ?: null,
            'is_active' => $this->is_active,
        ]);

        $this->cancel();
        session()->flash('message', 'Промокод сохранён.');
    }

    public function edit(int $id): void
    {
        $promo = PromoCode::findOrFail($id);
        $this->promo_id = $id;
        $this->isEditMode = true;
        $this->code = $promo->code;
        $this->title = $promo->title;
        $this->description = (string) ($promo->description ?? '');
        $this->type = $promo->type;
        $this->value = (string) $promo->value;
        $this->service_category = (string) ($promo->service_category ?? '');
        $this->min_amount = (string) $promo->min_amount;
        $this->max_discount = $promo->max_discount !== null ? (string) $promo->max_discount : '';
        $this->usage_limit = $promo->usage_limit !== null ? (string) $promo->usage_limit : '';
        $this->expires_at = $promo->expires_at?->format('Y-m-d') ?? '';
        $this->is_active = (bool) $promo->is_active;
        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        PromoCode::findOrFail($id)->delete();
        $this->cancel();
        session()->flash('message', 'Промокод удалён.');
    }

    public function assign(): void
    {
        $this->validate([
            'assignPromoId' => 'required|exists:promo_codes,id',
            'assignUserId' => 'required|exists:users,id',
        ]);

        $promo = PromoCode::findOrFail($this->assignPromoId);
        $promo->users()->syncWithoutDetaching([
            $this->assignUserId => ['assigned_at' => now()],
        ]);

        $this->reset(['assignPromoId', 'assignUserId']);
        session()->flash('message', 'Промокод выдан клиенту.');
    }

    public function revoke(int $promoId, int $userId): void
    {
        $assignment = DB::table('promo_code_user')
            ->where('promo_code_id', $promoId)
            ->where('user_id', $userId)
            ->first();

        if ($assignment && $assignment->used_at) {
            session()->flash('message', 'Нельзя отозвать уже использованный промокод.');
            return;
        }

        DB::table('promo_code_user')->where('promo_code_id', $promoId)->where('user_id', $userId)->delete();
        session()->flash('message', 'Промокод отозван.');
    }

    public function cancel(): void
    {
        $this->reset(['promo_id', 'isEditMode', 'code', 'title', 'description', 'value', 'service_category', 'min_amount', 'max_discount', 'usage_limit', 'expires_at']);
        $this->type = 'percent';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'promos' => PromoCode::withCount('users')->latest()->get(),
            'clients' => User::role('client')->orderBy('surname')->orderBy('name')->get(),
            'categories' => Service::CATEGORIES,
            'assignments' => DB::table('promo_code_user')
                ->join('users', 'users.id', '=', 'promo_code_user.user_id')
                ->join('promo_codes', 'promo_codes.id', '=', 'promo_code_user.promo_code_id')
                ->select('promo_code_user.*', 'users.surname', 'users.name as user_name', 'users.email', 'promo_codes.code', 'promo_codes.title')
                ->latest('promo_code_user.id')
                ->limit(30)
                ->get(),
        ];
    }
}; ?>

<div>
    <div class="mb-6">
        <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Маркетинг</div>
        <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Промокоды</h1>
        <p class="mt-1 muted">Создавайте скидки, ограничивайте категории услуг и выдавайте коды клиентам в кошелёк.</p>
    </div>

    @if (session()->has('message'))
        <div class="mb-5 alert-success">{{ session('message') }}</div>
    @endif

    @include('livewire.partials.delete-modal')

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_400px]">
        <div class="space-y-6">
            <div class="card card-pad">
                <h2 class="section-title">Все промокоды</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>Код</th><th>Скидка</th><th>Категория</th><th>Использовано</th><th>Выдано</th><th></th></tr></thead>
                        <tbody>
                            @forelse($promos as $promo)
                                <tr>
                                    <td>
                                        <div class="font-mono text-xs font-bold text-stone-900">{{ $promo->code }}</div>
                                        <div class="text-[11px] text-stone-500">{{ $promo->title }}</div>
                                    </td>
                                    <td><span class="badge bg-amber-100 text-amber-800">{{ $promo->type_label }}</span></td>
                                    <td class="text-xs text-stone-500">{{ $promo->service_category ? ($categories[$promo->service_category] ?? $promo->service_category) : 'Любая' }}</td>
                                    <td class="text-xs">{{ $promo->used_count }} / {{ $promo->usage_limit ?? '∞' }}</td>
                                    <td class="text-xs">{{ $promo->users_count }}</td>
                                    <td class="whitespace-nowrap text-right">
                                        <button type="button" wire:click="edit({{ $promo->id }})" class="text-xs font-semibold text-teal-700 hover:underline">Ред.</button>
                                        <button type="button" wire:click="askDelete({{ $promo->id }}, @js('промокод '.$promo->code))" class="ml-3 text-xs font-semibold text-rose-600 hover:underline">Удалить</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-stone-400">Промокодов нет</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="section-title">Выданные промокоды</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>Клиент</th><th>Промокод</th><th>Статус</th><th></th></tr></thead>
                        <tbody>
                            @forelse($assignments as $assignment)
                                <tr>
                                    <td>
                                        <div class="text-sm font-semibold text-stone-800">{{ $assignment->surname }} {{ $assignment->user_name }}</div>
                                        <div class="text-[11px] text-stone-400">{{ $assignment->email }}</div>
                                    </td>
                                    <td class="font-mono text-xs font-bold">{{ $assignment->code }}</td>
                                    <td>
                                        @if($assignment->used_at)
                                            <span class="badge bg-stone-100 text-stone-500">Использован</span>
                                        @else
                                            <span class="badge bg-emerald-100 text-emerald-800">Активен</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        @unless($assignment->used_at)
                                            <button type="button" wire:click="revoke({{ $assignment->promo_code_id }}, {{ $assignment->user_id }})" class="text-xs font-semibold text-rose-600 hover:underline">Отозвать</button>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-stone-400">Промокоды ещё не выдавались</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <aside class="space-y-6">
            <div class="card card-pad">
                <h2 class="section-title">{{ $isEditMode ? 'Изменить промокод' : 'Новый промокод' }}</h2>
                <div class="mt-4 space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Код</label>
                            <input wire:model="code" class="field font-mono uppercase" placeholder="TIRE20">
                            @error('code')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Тип</label>
                            <select wire:model.live="type" class="field">
                                <option value="percent">Процент</option>
                                <option value="fixed">Фиксированная сумма</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="label">Название</label>
                        <input wire:model="title" class="field" placeholder="−20% на шиномонтаж">
                        @error('title')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">{{ $type === 'percent' ? 'Скидка, %' : 'Скидка, ₽' }}</label>
                            <input type="number" step="0.01" wire:model="value" class="field">
                            @error('value')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Категория</label>
                            <select wire:model="service_category" class="field">
                                <option value="">Любая услуга</option>
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Мин. сумма, ₽</label>
                            <input type="number" wire:model="min_amount" class="field">
                        </div>
                        <div>
                            <label class="label">Макс. скидка, ₽</label>
                            <input type="number" wire:model="max_discount" class="field" placeholder="без ограничения">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Лимит использований</label>
                            <input type="number" wire:model="usage_limit" class="field" placeholder="∞">
                        </div>
                        <div>
                            <label class="label">Действует до</label>
                            <input type="date" wire:model="expires_at" class="field">
                        </div>
                    </div>
                    <div>
                        <label class="label">Описание</label>
                        <textarea wire:model="description" rows="2" class="field"></textarea>
                    </div>
                    <label class="flex items-center gap-2 text-sm font-medium text-stone-600">
                        <input type="checkbox" wire:model="is_active" class="rounded border-stone-300 text-teal-600 focus:ring-teal-500"> Промокод активен
                    </label>
                </div>
                <div class="mt-5 flex gap-2">
                    <button type="button" wire:click="store" class="flex-1 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">{{ $isEditMode ? 'Обновить' : 'Создать' }}</button>
                    @if($isEditMode)
                        <button type="button" wire:click="cancel" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-600">Отмена</button>
                    @endif
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="section-title">Выдать промокод</h2>
                <div class="mt-3 space-y-3">
                    <select wire:model="assignPromoId" class="field">
                        <option value="">Выберите промокод</option>
                        @foreach($promos as $promo)
                            <option value="{{ $promo->id }}">{{ $promo->code }} · {{ $promo->title }}</option>
                        @endforeach
                    </select>
                    @error('assignPromoId')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    <select wire:model="assignUserId" class="field">
                        <option value="">Выберите клиента</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->full_name }} · {{ $client->email }}</option>
                        @endforeach
                    </select>
                    @error('assignUserId')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    <button type="button" wire:click="assign" class="w-full rounded-xl bg-stone-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-900">Выдать клиенту</button>
                </div>
            </div>
        </aside>
    </div>
</div>
