<?php

use App\Livewire\Concerns\ScrollsToCrudForm;
use App\Livewire\Concerns\WithDeleteConfirmation;
use App\Models\Part;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use ScrollsToCrudForm;
    use WithDeleteConfirmation;
    use WithPagination;

    public function canManage(): bool
    {
        $user = Auth::user();

        return $user && ($user->isAdmin() || $user->isManager());
    }

    public string $search = '';
    public string $name = '';
    public string $description = '';
    public string $price = '';
    public string $category = '';
    public string $duration_minutes = '60';
    public string $buffer_minutes = '20';
    public ?int $service_id = null;
    public bool $isEditMode = false;

    /** @var array<int, array{part_id: ?int, quantity: int|string, is_required: bool}> */
    public array $partLines = [];

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'price' => 'required|numeric|min:0',
            'category' => 'nullable|string|max:50',
            'duration_minutes' => 'required|integer|min:10|max:600',
            'buffer_minutes' => 'required|integer|min:0|max:120',
            'partLines' => 'array',
            'partLines.*.part_id' => 'nullable|exists:parts,id',
            'partLines.*.quantity' => 'required|integer|min:1|max:100',
            'partLines.*.is_required' => 'boolean',
        ];
    }

    public function mount(): void
    {
        $this->partLines = [$this->emptyPartLine()];
    }

    protected function emptyPartLine(): array
    {
        return ['part_id' => null, 'quantity' => 1, 'is_required' => true];
    }

    public function addPartLine(): void
    {
        $this->partLines[] = $this->emptyPartLine();
    }

    public function removePartLine(int $index): void
    {
        unset($this->partLines[$index]);
        $this->partLines = array_values($this->partLines);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'services' => Service::query()
                ->withCount(['parts', 'mechanics'])
                ->when($this->search !== '', function ($q) {
                    $q->where(function ($q2) {
                        $q2->where('name', 'like', "%{$this->search}%")
                            ->orWhere('description', 'like', "%{$this->search}%");
                    });
                })
                ->orderBy('category')
                ->orderBy('name')
                ->paginate(10),
            'parts' => Part::orderBy('name')->get(),
            'categories' => Service::CATEGORIES,
        ];
    }

    public function store(): void
    {
        if (! $this->canManage()) {
            abort(403);
        }

        $this->validate();

        $service = Service::updateOrCreate(
            ['id' => $this->service_id],
            [
                'name' => $this->name,
                'description' => $this->description ?: null,
                'price' => $this->price,
                'category' => $this->category ?: null,
                'duration_minutes' => (int) $this->duration_minutes,
                'buffer_minutes' => (int) $this->buffer_minutes,
            ]
        );

        $pivot = [];
        foreach ($this->partLines as $line) {
            if (empty($line['part_id'])) {
                continue;
            }
            $pivot[(int) $line['part_id']] = [
                'quantity' => (int) $line['quantity'],
                'is_required' => (bool) $line['is_required'],
            ];
        }
        $service->parts()->sync($pivot);

        $this->cancel();
        session()->flash('message', 'Услуга сохранена.');
    }

    public function edit(int $id): void
    {
        $service = Service::with('parts')->findOrFail($id);
        $this->service_id = $id;
        $this->name = $service->name;
        $this->description = (string) ($service->description ?? '');
        $this->price = (string) $service->price;
        $this->category = (string) ($service->category ?? '');
        $this->duration_minutes = (string) $service->duration_minutes;
        $this->buffer_minutes = (string) $service->buffer_minutes;
        $this->partLines = $service->parts->map(fn (Part $part) => [
            'part_id' => $part->id,
            'quantity' => $part->pivot->quantity,
            'is_required' => (bool) $part->pivot->is_required,
        ])->all();
        if ($this->partLines === []) {
            $this->partLines = [$this->emptyPartLine()];
        }
        $this->isEditMode = true;
        $this->resetValidation();
        $this->scrollToCrudForm();
    }

    public function delete(int $id): void
    {
        if (! $this->canManage()) {
            abort(403);
        }

        Service::findOrFail($id)->delete();
        session()->flash('message', 'Услуга удалена.');
    }

    public function cancel(): void
    {
        $this->reset(['name', 'description', 'price', 'category', 'duration_minutes', 'buffer_minutes', 'service_id', 'isEditMode', 'partLines']);
        $this->duration_minutes = '60';
        $this->buffer_minutes = '20';
        $this->partLines = [$this->emptyPartLine()];
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Каталог</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Услуги и работы</h1>
            <p class="mt-1 muted">Длительность, перерыв между записями и необходимые запчасти для каждой услуги.</p>
        </div>
        <span class="chip">{{ $services->total() }} услуг</span>
    </div>

    @if (session()->has('message'))
        <div class="mb-5 alert-success">{{ session('message') }}</div>
    @endif

    @include('livewire.partials.delete-modal')

    @if ($this->canManage())
        <div id="crud-form" wire:key="service-form-{{ $isEditMode ? 'edit-'.$service_id : 'new' }}" class="card card-pad mb-6 ring-2 {{ $isEditMode ? 'ring-teal-200' : 'ring-transparent' }}">
            <h3 class="section-title">{{ $isEditMode ? 'Изменить услугу' : 'Новая услуга' }}</h3>
            @if($isEditMode)
                <p class="mt-1 text-sm text-teal-700">Редактирование #{{ $service_id }}</p>
            @endif

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="label">Название *</label>
                    <input wire:model="name" class="field">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label class="label">Описание</label>
                    <textarea wire:model="description" rows="2" class="field"></textarea>
                    @error('description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Цена работы, ₽ *</label>
                    <input type="number" step="0.01" wire:model="price" class="field">
                    @error('price')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Категория</label>
                    <select wire:model="category" class="field">
                        <option value="">Без категории</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Длительность, мин *</label>
                    <input type="number" min="10" step="5" wire:model="duration_minutes" class="field">
                    @error('duration_minutes')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Перерыв после услуги, мин *</label>
                    <input type="number" min="0" step="5" wire:model="buffer_minutes" class="field">
                    <p class="mt-1 text-xs text-stone-400">Время на уборку бокса и отдых мастера.</p>
                    @error('buffer_minutes')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-bold text-stone-800">Запчасти для услуги</h4>
                        <p class="text-xs text-stone-400">Их стоимость прибавится к работе, если клиент не привезёт свои.</p>
                    </div>
                    <button type="button" wire:click="addPartLine" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">+ Строка</button>
                </div>

                <div class="mt-3 space-y-2">
                    @foreach($partLines as $index => $line)
                        <div class="flex flex-wrap items-end gap-2 rounded-xl border border-stone-200 p-2.5" wire:key="part-line-{{ $index }}">
                            <div class="min-w-[200px] flex-1">
                                <label class="text-[10px] font-bold uppercase text-stone-400">Запчасть</label>
                                <select wire:model="partLines.{{ $index }}.part_id" class="field mt-0.5 text-xs">
                                    <option value="">— не выбрана —</option>
                                    @foreach($parts as $part)
                                        <option value="{{ $part->id }}">{{ $part->name }} · {{ number_format($part->retail_price, 0, '.', ' ') }} ₽</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="w-24">
                                <label class="text-[10px] font-bold uppercase text-stone-400">Кол-во</label>
                                <input type="number" min="1" wire:model="partLines.{{ $index }}.quantity" class="field mt-0.5 text-xs">
                            </div>
                            <label class="flex items-center gap-1.5 pb-2 text-xs font-medium text-stone-600">
                                <input type="checkbox" wire:model="partLines.{{ $index }}.is_required" class="rounded border-stone-300 text-teal-600 focus:ring-teal-500"> Обязательная
                            </label>
                            <button type="button" wire:click="removePartLine({{ $index }})" class="mb-1 rounded-lg p-1.5 text-rose-500 hover:bg-rose-50"><x-icon name="trash" class="h-4 w-4" /></button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 flex gap-2">
                <button type="button" wire:click="store" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">{{ $isEditMode ? 'Обновить' : 'Создать' }}</button>
                @if($isEditMode)
                    <button type="button" wire:click="cancel" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-600">Отмена</button>
                @endif
            </div>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="border-b border-stone-100 p-4">
            <div class="relative max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-stone-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input wire:model.live.debounce.300ms="search" placeholder="Поиск по названию или описанию…" class="field pl-9">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Услуга</th><th>Категория</th><th>Длительность</th><th>Запчасти</th><th>Мастера</th><th>Цена</th><th></th></tr></thead>
                <tbody>
                    @forelse($services as $service)
                        <tr>
                            <td>
                                <div class="font-semibold text-stone-900">{{ $service->name }}</div>
                                <div class="line-clamp-1 text-[11px] text-stone-400">{{ $service->description ?? '—' }}</div>
                            </td>
                            <td><span class="badge bg-stone-100 text-stone-600">{{ $service->category_label }}</span></td>
                            <td class="text-xs text-stone-500">{{ $service->duration_label }} <span class="text-stone-300">+ {{ $service->buffer_minutes }} мин</span></td>
                            <td class="text-xs text-stone-500">{{ $service->parts_count }}</td>
                            <td class="text-xs text-stone-500">{{ $service->mechanics_count }}</td>
                            <td class="font-semibold">{{ number_format($service->price, 2, '.', ' ') }} ₽</td>
                            <td class="whitespace-nowrap text-right">
                                @if ($this->canManage())
                                    <button type="button" wire:click="edit({{ $service->id }})" class="text-xs font-semibold text-teal-700 hover:underline">Ред.</button>
                                    <button type="button" wire:click="askDelete({{ $service->id }}, @js($service->name))" class="ml-3 text-xs font-semibold text-rose-600 hover:underline">Удалить</button>
                                @else
                                    <span class="text-xs text-stone-400">Только просмотр</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-stone-400">Услуги не найдены</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $services->links() }}</div>
    </div>
</div>
