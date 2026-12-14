<?php

use App\Models\Branch;
use App\Livewire\Concerns\WithDeleteConfirmation;
use Livewire\Volt\Component;

new class extends Component
{
    use WithDeleteConfirmation;

    public ?int $branch_id = null;
    public bool $isEditMode = false;

    public string $name = '';
    public string $address = '';
    public string $city = 'Саратов';
    public string $phone = '';
    public string $email = '';
    public string $description = '';
    public string $opens_at = '09:00';
    public string $closes_at = '20:00';
    public bool $is_active = true;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:120',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'description' => 'nullable|string|max:1000',
            'opens_at' => 'required|date_format:H:i',
            'closes_at' => 'required|date_format:H:i',
            'is_active' => 'boolean',
        ];
    }

    public function store(): void
    {
        $this->validate();

        Branch::updateOrCreate(['id' => $this->branch_id], [
            'name' => $this->name,
            'address' => $this->address,
            'city' => $this->city,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'description' => $this->description ?: null,
            'opens_at' => $this->opens_at,
            'closes_at' => $this->closes_at,
            'is_active' => $this->is_active,
        ]);

        $this->cancel();
        session()->flash('message', 'Филиал сохранён.');
    }

    public function edit(int $id): void
    {
        $branch = Branch::findOrFail($id);
        $this->branch_id = $id;
        $this->isEditMode = true;
        $this->name = $branch->name;
        $this->address = $branch->address;
        $this->city = $branch->city;
        $this->phone = (string) ($branch->phone ?? '');
        $this->email = (string) ($branch->email ?? '');
        $this->description = (string) ($branch->description ?? '');
        $this->opens_at = substr((string) $branch->opens_at, 0, 5);
        $this->closes_at = substr((string) $branch->closes_at, 0, 5);
        $this->is_active = (bool) $branch->is_active;
        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        Branch::findOrFail($id)->delete();
        $this->cancel();
        session()->flash('message', 'Филиал удалён.');
    }

    public function cancel(): void
    {
        $this->reset(['branch_id', 'isEditMode', 'name', 'address', 'phone', 'email', 'description']);
        $this->city = 'Саратов';
        $this->opens_at = '09:00';
        $this->closes_at = '20:00';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'branches' => Branch::withCount(['rooms', 'workplaces', 'mechanics', 'managers'])->orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Инфраструктура</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Филиалы и боксы</h1>
            <p class="mt-1 muted">Три точки в Саратове. У каждого филиала свои мастера, боксы и график работы.</p>
        </div>
        <a href="{{ route('rooms.index') }}" class="chip hover:bg-stone-50">Помещения и боксы →</a>
    </div>

    @if (session()->has('message'))
        <div class="mb-5 alert-success">{{ session('message') }}</div>
    @endif

    @include('livewire.partials.delete-modal')

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-4">
            @foreach($branches as $branch)
                <div class="card card-pad">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-teal-700"><x-icon name="building" class="h-5 w-5" /></span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-base font-extrabold text-stone-900">{{ $branch->name }}</h2>
                                    <span class="badge {{ $branch->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-500' }}">{{ $branch->is_active ? 'Работает' : 'Закрыт' }}</span>
                                </div>
                                <div class="mt-1 text-sm text-stone-500">{{ $branch->full_address }}</div>
                                <div class="mt-1 text-xs text-stone-400">{{ $branch->working_hours }} @if($branch->phone) · {{ $branch->phone }} @endif</div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="edit({{ $branch->id }})" class="rounded-lg border border-stone-200 px-3 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">Изменить</button>
                            <button type="button" wire:click="askDelete({{ $branch->id }}, @js('филиал «'.$branch->name.'»'))" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Удалить</button>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div class="rounded-xl bg-stone-50 p-2.5 text-center ring-1 ring-stone-100"><div class="text-lg font-extrabold text-stone-900">{{ $branch->workplaces_count }}</div><div class="text-[10px] font-bold uppercase tracking-wide text-stone-400">боксов</div></div>
                        <div class="rounded-xl bg-stone-50 p-2.5 text-center ring-1 ring-stone-100"><div class="text-lg font-extrabold text-stone-900">{{ $branch->mechanics_count }}</div><div class="text-[10px] font-bold uppercase tracking-wide text-stone-400">механиков</div></div>
                        <div class="rounded-xl bg-stone-50 p-2.5 text-center ring-1 ring-stone-100"><div class="text-lg font-extrabold text-stone-900">{{ $branch->managers_count }}</div><div class="text-[10px] font-bold uppercase tracking-wide text-stone-400">менеджеров</div></div>
                        <div class="rounded-xl bg-stone-50 p-2.5 text-center ring-1 ring-stone-100"><div class="text-lg font-extrabold text-stone-900">{{ $branch->rooms_count }}</div><div class="text-[10px] font-bold uppercase tracking-wide text-stone-400">помещений</div></div>
                    </div>
                </div>
            @endforeach
        </div>

        <aside wire:key="branch-form-{{ $isEditMode ? 'edit-'.$branch_id : 'new' }}" class="card card-pad h-fit">
            <h2 class="section-title">{{ $isEditMode ? 'Изменить филиал' : 'Новый филиал' }}</h2>
            <div class="mt-4 space-y-3">
                <div>
                    <label class="label">Название</label>
                    <input wire:model="name" class="field" placeholder="Ленинский">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Адрес</label>
                    <input wire:model="address" class="field" placeholder="ул. Центральная, 6">
                    @error('address')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Город</label>
                        <input wire:model="city" class="field">
                        @error('city')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Телефон</label>
                        <input wire:model="phone" class="field">
                    </div>
                </div>
                <div>
                    <label class="label">Email</label>
                    <input wire:model="email" class="field">
                    @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Открытие</label>
                        <input type="time" wire:model="opens_at" class="field">
                        @error('opens_at')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Закрытие</label>
                        <input type="time" wire:model="closes_at" class="field">
                        @error('closes_at')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label class="label">Описание</label>
                    <textarea wire:model="description" rows="3" class="field"></textarea>
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-stone-600">
                    <input type="checkbox" wire:model="is_active" class="rounded border-stone-300 text-teal-600 focus:ring-teal-500"> Филиал работает
                </label>
            </div>
            <div class="mt-5 flex gap-2">
                <button type="button" wire:click="store" class="flex-1 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">{{ $isEditMode ? 'Обновить' : 'Создать' }}</button>
                @if($isEditMode)
                    <button type="button" wire:click="cancel" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-600">Отмена</button>
                @endif
            </div>
        </aside>
    </div>
</div>

