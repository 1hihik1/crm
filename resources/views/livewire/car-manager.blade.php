<?php

use App\Livewire\Concerns\ScrollsToCrudForm;
use App\Livewire\Concerns\WithDeleteConfirmation;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\User;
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

    public function canManageCars(): bool
    {
        $user = Auth::user();

        return $user && ($user->isAdmin() || $user->isClient());
    }

    public string $search = '';
    public ?int $user_id = null;
    public ?int $carModelId = null;
    public string $brand = '';
    public string $model = '';
    public string $year = '';
    public string $vin = '';
    public string $license_plate = '';
    public ?int $car_id = null;
    public bool $isEditMode = false;
    public ?string $existingImagePath = null;
    public $photo = null;

    protected function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'year' => 'required|integer|min:1900|max:'.date('Y'),
            'vin' => 'required|string|size:17|unique:cars,vin,'.$this->car_id,
            'license_plate' => [
                'nullable',
                'string',
                'regex:/^[АВЕКМНОРСТУХ]\d{3}[АВЕКМНОРСТУХ]{2}\s\d{2,3}$/u',
            ],
            'photo' => 'nullable|image|max:5120',
        ];
    }

    protected function messages(): array
    {
        return [
            'vin.size' => 'VIN-номер должен состоять ровно из 17 символов.',
            'vin.unique' => 'Автомобиль с таким VIN уже зарегистрирован в системе.',
            'year.max' => 'Год выпуска не может быть в будущем.',
            'license_plate.regex' => 'Госномер введён неверно. Формат: А123АА 77 (или 777).',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCarModelId($value): void
    {
        if (! $value) {
            return;
        }

        $carModel = CarModel::find($value);
        if ($carModel) {
            $this->brand = $carModel->brand;
            $this->model = $carModel->model;
            $this->year = (string) $carModel->year;
        }
    }

    public function with(): array
    {
        $user = Auth::user();
        $query = Car::query();

        if ($user?->isClient()) {
            $query->where('user_id', $user->id);
        }

        if ($user?->isMechanic()) {
            $query->whereHas('orders', fn ($q) => $q->where('employee_id', $user->id));
        }

        return [
            'cars' => $query->where(function ($q) {
                    $q->where('brand', 'like', "%{$this->search}%")
                        ->orWhere('model', 'like', "%{$this->search}%")
                        ->orWhere('vin', 'like', "%{$this->search}%")
                        ->orWhere('license_plate', 'like', "%{$this->search}%");
                })
                ->with('owner')
                ->latest()
                ->paginate(10),
            'users' => User::all()->filter(fn ($u) => $u->isClient())->values(),
            'carModels' => CarModel::orderBy('brand')->orderBy('model')->get(),
        ];
    }

    public function store(): void
    {
        if (! $this->canManageCars()) {
            abort(403);
        }

        if (Auth::user()->isClient()) {
            $this->user_id = Auth::id();
        }

        $this->license_plate = (string) Car::normalizeLicensePlate($this->license_plate);
        $this->vin = mb_strtoupper(trim($this->vin));

        $this->validate();

        if ($this->car_id) {
            $existing = Car::findOrFail($this->car_id);
            if (Auth::user()->isClient() && $existing->user_id !== Auth::id()) {
                abort(403);
            }
        }

        $data = [
            'user_id' => $this->user_id,
            'brand' => $this->brand,
            'model' => $this->model,
            'year' => (int) $this->year,
            'vin' => strtoupper($this->vin),
            'license_plate' => $this->license_plate ?: null,
        ];

        if ($this->photo) {
            $path = $this->photo->store('cars', 'public');
            if ($this->existingImagePath) {
                Storage::disk('public')->delete($this->existingImagePath);
            }
            $data['image_path'] = $path;
        }

        Car::updateOrCreate(['id' => $this->car_id], $data);

        $this->cancel();
        session()->flash('message', 'Автомобиль успешно сохранён.');
    }

    public function edit(int $id): void
    {
        $car = Car::findOrFail($id);
        if (Auth::user()->isClient() && $car->user_id !== Auth::id()) {
            abort(403);
        }

        $this->car_id = $id;
        $this->user_id = $car->user_id;
        $this->brand = $car->brand;
        $this->model = $car->model;
        $this->year = (string) $car->year;
        $this->vin = $car->vin;
        $this->license_plate = (string) ($car->license_plate ?? '');
        $this->existingImagePath = $car->image_path;
        $this->photo = null;
        $this->carModelId = CarModel::where('brand', $car->brand)->where('model', $car->model)->value('id');
        $this->isEditMode = true;
        $this->resetValidation();
        $this->scrollToCrudForm();
    }

    public function delete(int $id): void
    {
        if (! $this->canManageCars()) {
            abort(403);
        }

        $car = Car::findOrFail($id);
        if (Auth::user()->isClient() && $car->user_id !== Auth::id()) {
            abort(403);
        }

        if ($car->image_path) {
            Storage::disk('public')->delete($car->image_path);
        }
        $car->delete();
        session()->flash('message', 'Автомобиль удалён.');
    }

    public function cancel(): void
    {
        $this->reset(['user_id', 'carModelId', 'brand', 'model', 'year', 'vin', 'license_plate', 'car_id', 'isEditMode', 'existingImagePath']);
        $this->photo = null;
        $this->resetValidation();
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Гараж</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Автомобили</h1>
            <p class="mt-1 muted">Фото, VIN, история обслуживания и рекомендации механиков по каждой машине.</p>
        </div>
        <span class="chip">{{ $cars->total() }} авто</span>
    </div>

    @if (session()->has('message'))
        <div class="mb-5 alert-success">{{ session('message') }}</div>
    @endif

    @include('livewire.partials.delete-modal')

    @if ($this->canManageCars())
        <div id="crud-form" wire:key="car-form-{{ $isEditMode ? 'edit-'.$car_id : 'new' }}" class="card card-pad mb-6 ring-2 {{ $isEditMode ? 'ring-teal-200' : 'ring-transparent' }}">
            <h3 class="section-title">{{ $isEditMode ? 'Изменить автомобиль' : 'Новый автомобиль' }}</h3>
            @if($isEditMode)
                <p class="mt-1 text-sm text-teal-700">Редактирование #{{ $car_id }}</p>
            @endif

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="label">Владелец *</label>
                    @if(Auth::user()->isClient())
                        <div class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm font-semibold text-stone-700">{{ Auth::user()->full_name }}</div>
                    @else
                        <select wire:model="user_id" class="field">
                            <option value="">-- Выберите клиента --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->full_name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        @error('user_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    @endif
                </div>
                <div>
                    <label class="label">Модель из справочника</label>
                    <select wire:model.live="carModelId" class="field">
                        <option value="">-- выбрать --</option>
                        @foreach($carModels as $carModel)
                            <option value="{{ $carModel->id }}">{{ $carModel->brand }} {{ $carModel->model }} ({{ $carModel->year }})</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-stone-400">Подставит марку, модель и год. Если вашей модели нет в справочнике, впишите данные вручную ниже.</p>
                </div>
                <div>
                    <label class="label">Марка *</label>
                    <input wire:model="brand" class="field">
                    @error('brand')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Модель *</label>
                    <input wire:model="model" class="field">
                    @error('model')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Год выпуска *</label>
                    <input type="number" wire:model="year" class="field">
                    @error('year')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">VIN *</label>
                    <input wire:model="vin" maxlength="17" class="field font-mono uppercase">
                    @error('vin')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Госномер</label>
                    <input wire:model="license_plate" class="field" placeholder="А123АА 64">
                    @error('license_plate')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Фото автомобиля</label>
                    <div class="flex items-center gap-3">
                        <div class="flex h-16 w-24 items-center justify-center overflow-hidden rounded-xl border border-stone-200 bg-stone-50 text-stone-300">
                            @if($photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="h-full w-full object-cover">
                            @elseif($existingImagePath && $isEditMode)
                                <img src="{{ Storage::url($existingImagePath) }}" class="h-full w-full object-cover">
                            @else
                                <x-icon name="car" class="h-7 w-7" />
                            @endif
                        </div>
                        <input type="file" wire:model="photo" accept="image/*" class="block w-full text-xs text-stone-500 file:mr-2 file:rounded-lg file:border-0 file:bg-teal-50 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-teal-700">
                    </div>
                    @error('photo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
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
                <input wire:model.live.debounce.300ms="search" placeholder="Поиск по марке, модели, VIN или номеру…" class="field pl-9">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead><tr><th>Фото</th><th>Автомобиль</th><th>Владелец</th><th>Год</th><th>VIN</th><th>Номер</th><th></th></tr></thead>
                <tbody>
                    @forelse($cars as $car)
                        <tr>
                            <td>
                                <div class="flex h-12 w-16 items-center justify-center overflow-hidden rounded-lg border border-stone-200 bg-stone-50">
                                    @if($car->image_path)
                                        <img src="{{ Storage::url($car->image_path) }}" class="h-full w-full object-cover" alt="">
                                    @else
                                        <x-icon name="car" class="h-6 w-6 text-stone-300" />
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="font-semibold text-stone-900">{{ $car->brand }} {{ $car->model }}</div>
                                <div class="text-[11px] text-stone-400">ID #{{ $car->id }}</div>
                            </td>
                            <td class="text-sm text-stone-600">{{ $car->owner?->full_name ?? '—' }}</td>
                            <td class="text-sm">{{ $car->year }}</td>
                            <td class="font-mono text-xs text-stone-500">{{ $car->vin }}</td>
                            <td class="text-sm">{{ $car->license_plate ?? '—' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if(!Auth::user()->isManager() || Auth::user()->isAdmin())
                                    <a href="{{ route('cars.detail', $car->id) }}" class="text-xs font-semibold text-teal-700 hover:underline">Открыть</a>
                                @endif
                                @if ($this->canManageCars())
                                    <button type="button" wire:click="edit({{ $car->id }})" class="ml-3 text-xs font-semibold text-stone-600 hover:underline">Ред.</button>
                                    <button type="button" wire:click="askDelete({{ $car->id }}, @js($car->brand.' '.$car->model))" class="ml-3 text-xs font-semibold text-rose-600 hover:underline">Удалить</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-stone-400">Автомобили не найдены</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4">{{ $cars->links() }}</div>
    </div>
</div>
