<?php

use App\Livewire\Concerns\ScrollsToCrudForm;
use App\Livewire\Concerns\WithDeleteConfirmation;
use App\Models\CarModel;
use App\Models\Part;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component
{
    use ScrollsToCrudForm;
    use WithDeleteConfirmation;
    use WithFileUploads;
    use WithPagination;

    public function canManage(): bool
    {
        $user = Auth::user();

        return $user && ($user->isAdmin() || $user->isManager());
    }

    public string $search = '';
    public string $tab = 'list';
    public string $name = '';
    public string $manufacturer = '';
    public string $category = '';
    public string $description = '';
    public string $retail_price = '';
    public string $characteristicsJson = '';
    public array $compatibleModelIds = [];
    public ?int $part_id = null;
    public bool $isEditMode = false;
    public ?string $existingImagePath = null;

    public $photo = null;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'retail_price' => 'required|numeric|min:0',
            'photo' => 'nullable|image|max:5120',
            'characteristicsJson' => 'nullable|json',
            'compatibleModelIds' => 'array',
            'compatibleModelIds.*' => 'exists:car_models,id',
        ];
    }

    protected function messages(): array
    {
        return [
            'characteristicsJson.json' => 'Характеристики должны быть корректным JSON-объектом.',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function createNew(): void
    {
        $this->cancel();
        $this->tab = 'form';
    }

    protected function characteristicsFromJson(): ?array
    {
        $raw = trim($this->characteristicsJson);
        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function with(): array
    {
        return [
            'parts' => Part::withCount('compatibleModels')
                ->withSum('stock as stock_qty', 'quantity')
                ->where('name', 'like', "%{$this->search}%")
                ->latest()
                ->paginate(10),
            'carModels' => CarModel::orderBy('brand')->orderBy('model')->get()->groupBy('brand'),
        ];
    }

    public function store(): void
    {
        if (! $this->canManage()) {
            abort(403);
        }

        $this->validate();

        $data = [
            'name' => $this->name,
            'manufacturer' => $this->manufacturer ?: null,
            'category' => $this->category ?: null,
            'description' => $this->description ?: null,
            'retail_price' => $this->retail_price,
            'characteristics' => $this->characteristicsFromJson(),
        ];

        if ($this->photo) {
            $path = $this->photo->store('parts', 'public');
            if ($this->existingImagePath) {
                Storage::disk('public')->delete($this->existingImagePath);
            }
            $data['image_path'] = $path;
        }

        $part = Part::updateOrCreate(['id' => $this->part_id], $data);
        $part->compatibleModels()->sync($this->compatibleModelIds);

        $this->cancel();
        session()->flash('message', 'Запчасть успешно сохранена.');
    }
    public function edit(int $id): void
    {
        $part = Part::with('compatibleModels')->findOrFail($id);
        $this->part_id = $id;
        $this->name = $part->name;
        $this->manufacturer = (string) ($part->manufacturer ?? '');
        $this->category = (string) ($part->category ?? '');
        $this->description = (string) ($part->description ?? '');
        $this->retail_price = (string) $part->retail_price;
        $this->characteristicsJson = $part->characteristics
            ? json_encode($part->characteristics, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : '';
        $this->compatibleModelIds = $part->compatibleModels->pluck('id')->all();
        $this->existingImagePath = $part->image_path;
        $this->photo = null;
        $this->isEditMode = true;
        $this->resetValidation();
        $this->tab = 'form';
        $this->scrollToCrudForm();
    }

    public function delete(int $id): void
    {
        if (! $this->canManage()) {
            abort(403);
        }

        $part = Part::findOrFail($id);
        if ($part->image_path) {
            Storage::disk('public')->delete($part->image_path);
        }
        $part->delete();
        session()->flash('message', 'Запчасть удалена.');
    }

    public function cancel(): void
    {
        $this->photo = null;
        $this->existingImagePath = null;
        $this->tab = 'list';
        $this->reset(['name', 'manufacturer', 'category', 'description', 'retail_price', 'characteristicsJson', 'compatibleModelIds', 'part_id', 'isEditMode']);
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Каталог</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Запчасти</h1>
            <p class="mt-1 muted">Склад, совместимость с автомобилями, характеристики и закупочные цены поставщиков.</p>
        </div>
        <span class="chip">Всего позиций: {{ $parts->total() }}</span>
    </div>

    @if (session()->has('message'))
        <div class="mb-5 alert-success">{{ session('message') }}</div>
    @endif

    @include('livewire.partials.delete-modal')

    <div class="mb-5 flex w-fit flex-wrap gap-1.5 rounded-2xl border border-stone-200 bg-white p-1.5">
        <button type="button" wire:click="$set('tab', 'list')"
                class="rounded-xl px-4 py-2 text-sm font-semibold transition {{ $tab === 'list' ? 'bg-teal-700 text-white shadow-sm' : 'text-stone-500 hover:bg-stone-100' }}">
            Список запчастей <span class="ml-1 text-xs opacity-70">{{ $parts->total() }}</span>
        </button>
        @if($this->canManage())
            <button type="button" wire:click="createNew"
                    class="rounded-xl px-4 py-2 text-sm font-semibold transition {{ $tab === 'form' ? 'bg-teal-700 text-white shadow-sm' : 'text-stone-500 hover:bg-stone-100' }}">
                {{ $isEditMode ? 'Редактирование' : 'Добавить запчасть' }}
            </button>
        @endif
    </div>

    @if ($tab === 'form' && $this->canManage())
        <div id="crud-form" wire:key="part-form-{{ $isEditMode ? 'edit-'.$part_id : 'new' }}" class="card card-pad mb-6 ring-2 {{ $isEditMode ? 'ring-teal-200' : 'ring-transparent' }}">
            <h3 class="section-title">{{ $isEditMode ? 'Изменить запчасть' : 'Новая запчасть' }}</h3>
            @if($isEditMode)
                <p class="mt-1 text-sm text-teal-700">Редактирование #{{ $part_id }}</p>
            @endif

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="label">Название *</label>
                    <input wire:model="name" class="field">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Цена в сервисе, ₽ *</label>
                    <input type="number" step="0.01" wire:model="retail_price" class="field">
                    @error('retail_price')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Производитель</label>
                    <input wire:model="manufacturer" class="field" placeholder="Bosch, Mann, NGK...">
                </div>
                <div>
                    <label class="label">Категория</label>
                    <input wire:model="category" class="field" placeholder="Фильтры, Тормоза, Шины...">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Описание</label>
                    <textarea wire:model="description" rows="2" class="field" placeholder="Короткое описание для карточки запчасти"></textarea>
                    @error('description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label class="label">Фото запчасти</label>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-xl border border-stone-200 bg-stone-50 text-stone-300">
                            @if($photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="h-full w-full object-cover">
                            @elseif($existingImagePath && $isEditMode)
                                <img src="{{ Storage::url($existingImagePath) }}" class="h-full w-full object-cover">
                            @else
                                <x-icon name="package" class="h-8 w-8" />
                            @endif
                        </div>
                        <div class="flex-1">
                            <input type="file" wire:model="photo" accept="image/*" class="block w-full text-sm text-stone-500 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-teal-700 hover:file:bg-teal-100">
                            <div wire:loading wire:target="photo" class="mt-1 text-xs text-stone-500">Загрузка…</div>
                            <p class="mt-1 text-xs text-stone-400">JPG/PNG до 5 МБ. Фото появится в каталоге и карточке запчасти.</p>
                            @error('photo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="label">Характеристики (JSON)</label>
                    <textarea wire:model="characteristicsJson" rows="5" class="field font-mono text-xs"
                              placeholder='{"Резьба": "M20x1.5", "Высота": "96 мм", "Клапан": "Есть"}'></textarea>
                    <p class="mt-1 text-xs text-stone-400">Введите один JSON-объект целиком. Ключи и значения отобразятся в карточке запчасти.</p>
                    @error('characteristicsJson')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label class="label">Совместимость с автомобилями</label>
                    <p class="mb-2 text-xs text-stone-400">Отметьте марки и модели, к которым подходит деталь. Если ничего не отмечено — деталь универсальная.</p>
                    <div class="max-h-64 overflow-y-auto rounded-xl border border-stone-200 p-3">
                        @foreach($carModels as $brand => $models)
                            <div class="mb-3 last:mb-0">
                                <div class="mb-1 text-xs font-bold uppercase tracking-wide text-stone-500">{{ $brand }}</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($models as $model)
                                        <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-stone-200 px-2 py-1 text-xs text-stone-600 hover:border-teal-300">
                                            <input type="checkbox" wire:model="compatibleModelIds" value="{{ $model->id }}" class="rounded border-stone-300 text-teal-600 focus:ring-teal-500">
                                            {{ $model->model }} <span class="text-stone-400">{{ $model->year }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('compatibleModelIds.*')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-5 flex gap-2">
                <button type="button" wire:click="store" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">{{ $isEditMode ? 'Обновить' : 'Создать' }}</button>
                <button type="button" wire:click="cancel" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-600">Отмена</button>
            </div>
        </div>
    @else
        <div class="card overflow-hidden">
        <div class="border-b border-stone-100 p-4">
            <div class="relative max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-stone-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input wire:model.live.debounce.300ms="search" placeholder="Поиск по названию…" class="field pl-9">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Фото</th><th>Название</th><th>Категория</th><th>Остаток</th><th>Совместимость</th><th>Цена</th><th></th></tr></thead>
                <tbody>
                    @forelse($parts as $part)
                        <tr>
                            <td>
                                <div class="flex h-12 w-12 items-center justify-center overflow-hidden rounded-lg border border-stone-200 bg-stone-50">
                                    @if($part->image_path)
                                        <img src="{{ Storage::url($part->image_path) }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        <x-icon name="package" class="h-6 w-6 text-stone-300" />
                                    @endif
                                </div>
                            </td>
                            <td>
                                <a href="{{ route('parts.detail', $part->id) }}" class="font-semibold text-stone-900 hover:text-teal-700">{{ $part->name }}</a>
                                <div class="text-[11px] text-stone-400">{{ $part->manufacturer ?? '—' }}</div>
                            </td>
                            <td class="text-xs text-stone-500">{{ $part->category ?? '—' }}</td>
                            <td class="text-sm font-bold {{ (int) ($part->stock_qty ?? 0) <= 3 ? 'text-rose-600' : 'text-stone-800' }}">{{ (int) ($part->stock_qty ?? 0) }} шт.</td>
                            <td class="text-xs text-stone-500">{{ $part->compatible_models_count > 0 ? $part->compatible_models_count.' моделей' : 'Универсальная' }}</td>
                            <td class="font-semibold">{{ number_format($part->retail_price, 2, '.', ' ') }} ₽</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('parts.detail', $part->id) }}" class="text-xs font-semibold text-teal-700 hover:underline">Открыть</a>
                                @if ($this->canManage())
                                    <button type="button" wire:click="edit({{ $part->id }})" class="ml-3 text-xs font-semibold text-stone-600 hover:underline">Ред.</button>
                                    <button type="button" wire:click="askDelete({{ $part->id }}, @js($part->name))" class="ml-3 text-xs font-semibold text-rose-600 hover:underline">Удалить</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-stone-400">Запчасти не найдены</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $parts->links() }}</div>
    </div>
    @endif
</div>
