<?php

use App\Models\Part;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;

new class extends Component
{
    public int $partId;
    public ?Part $part = null;

    public function mount(int $id): void
    {
        abort_if(Auth::user()?->isClient(), 403);
        $this->partId = $id;
        $this->loadPart();
    }

    protected function loadPart(): void
    {
        $this->part = Part::with(['compatibleModels', 'stock.location.room.branch', 'supplierPrices.supplier', 'services'])->findOrFail($this->partId);
    }

    public function with(): array
    {
        $offers = $this->part?->supplierPrices->sortBy('purchase_price') ?? collect();

        return [
            'offers' => $offers,
            'totalStock' => (int) ($this->part?->stock->sum('quantity') ?? 0),
            'compatibility' => $this->part?->compatibleModels->groupBy('brand') ?? collect(),
            'imageUrl' => $this->part?->image_path ? Storage::url($this->part->image_path) : null,
        ];
    }
}; ?>

<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('parts.index') }}" class="chip hover:bg-stone-50">← Каталог запчастей</a>
        <span class="badge bg-stone-100 text-stone-600">Только для сотрудников</span>
    </div>

    @if (session()->has('part_message'))
        <div class="mb-5 alert-success">{{ session('part_message') }}</div>
    @endif

    <div class="card overflow-hidden">
        <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-[280px_1fr]">
            <div class="overflow-hidden rounded-2xl border border-stone-200 bg-stone-50">
                @if($imageUrl)
                    <img src="{{ $imageUrl }}" alt="{{ $part->name }}" class="h-64 w-full object-cover">
                @else
                    <div class="flex h-64 flex-col items-center justify-center gap-2 text-stone-300">
                        <x-icon name="package" class="h-14 w-14" />
                        <span class="text-xs font-semibold">Фото не загружено</span>
                    </div>
                @endif
            </div>

            <div>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-extrabold text-stone-900">{{ $part->name }}</h1>
                        <p class="mt-1 text-sm text-stone-500">{{ $part->manufacturer }} @if($part->category) · {{ $part->category }} @endif @if($part->type) · {{ $part->type }} @endif</p>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Цена в сервисе</div>
                        <div class="text-2xl font-extrabold text-teal-800">{{ number_format($part->retail_price, 2, '.', ' ') }} ₽</div>
                    </div>
                </div>

                <p class="mt-4 text-sm leading-relaxed text-stone-600">{{ $part->description ?: 'Описание пока не заполнено.' }}</p>

                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-stone-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-stone-400">На складе</div>
                        <div class="mt-1 text-lg font-extrabold {{ $totalStock <= 3 ? 'text-rose-600' : 'text-stone-900' }}">{{ $totalStock }} шт.</div>
                    </div>
                    <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-stone-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Поставщиков</div>
                        <div class="mt-1 text-lg font-extrabold text-stone-900">{{ $offers->count() }}</div>
                    </div>
                    <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-stone-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Мин. закупка</div>
                        <div class="mt-1 text-lg font-extrabold text-stone-900">{{ $offers->isNotEmpty() ? number_format($offers->min('purchase_price'), 0, '.', ' ') : '—' }} ₽</div>
                    </div>
                    <div class="rounded-xl bg-stone-50 p-3 ring-1 ring-stone-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Совместимость</div>
                        <div class="mt-1 text-lg font-extrabold text-stone-900">{{ $compatibility->isEmpty() ? 'Универсальная' : $compatibility->sum(fn ($m) => $m->count()).' моделей' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Характеристики --}}
        <div class="card card-pad">
            <h2 class="section-title">Характеристики</h2>
            @if(empty($part->characteristics))
                <p class="mt-3 text-sm text-stone-400">Характеристики не указаны.</p>
            @else
                <dl class="mt-3 divide-y divide-stone-100">
                    @foreach($part->characteristics as $key => $value)
                        <div class="flex items-start justify-between gap-4 py-2.5 text-sm">
                            <dt class="text-stone-500">{{ $key }}</dt>
                            <dd class="text-right font-semibold text-stone-800">{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        {{-- Совместимость --}}
        <div class="card card-pad">
            <h2 class="section-title">Совместимость с автомобилями</h2>
            <p class="mt-1 muted">Деталь подбирается под марку и модель автомобиля.</p>
            @if($compatibility->isEmpty())
                <div class="mt-3 alert-info">Универсальная деталь — подходит ко всем автомобилям.</div>
            @else
                <div class="mt-3 space-y-3">
                    @foreach($compatibility as $brand => $models)
                        <div class="rounded-xl border border-stone-200 p-3">
                            <div class="text-sm font-bold text-stone-900">{{ $brand }}</div>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @foreach($models as $model)
                                    <span class="chip">{{ $model->model }} <span class="text-stone-400">{{ $model->year }}</span></span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Остатки по складам --}}
        <div class="card card-pad">
            <h2 class="section-title">Остатки на складах</h2>
            <div class="mt-3 space-y-2">
                @forelse($part->stock as $stockRow)
                    <div class="flex items-center justify-between rounded-xl bg-stone-50 px-3 py-2.5 text-sm ring-1 ring-stone-100">
                        <span class="text-stone-600">{{ $stockRow->location?->room?->branch?->name ?? 'Склад' }} · {{ $stockRow->location?->room?->name ?? 'Склад' }} · {{ $stockRow->location?->name ?? 'Основная зона' }}</span>
                        <span class="font-bold {{ $stockRow->quantity <= 3 ? 'text-rose-600' : 'text-stone-900' }}">{{ $stockRow->quantity }} шт.</span>
                    </div>
                @empty
                    <p class="text-sm text-stone-400">Остатков нет.</p>
                @endforelse
            </div>

            @if($part->services->isNotEmpty())
                <h3 class="mt-5 text-xs font-bold uppercase tracking-wider text-stone-400">Используется в услугах</h3>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach($part->services as $service)
                        <span class="chip">{{ $service->name }} @if($service->pivot->quantity > 1)<span class="text-stone-400">× {{ $service->pivot->quantity }}</span>@endif</span>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Поставщики --}}
        <div class="card card-pad">
            <div class="flex items-center justify-between">
                <h2 class="section-title">Закупка у поставщиков</h2>
                <span class="badge bg-stone-100 text-stone-600">Условия поставщика</span>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($offers as $offer)
                    <div class="rounded-xl border border-stone-200 p-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="text-sm font-bold text-stone-900">{{ $offer->supplier?->name }}</div>
                                <div class="text-[11px] text-stone-500">{{ $offer->supplier?->address }} @if($offer->supplier?->phone) · {{ $offer->supplier?->phone }} @endif</div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-extrabold text-teal-800">{{ number_format((float) $offer->purchase_price, 2, '.', ' ') }} ₽</div>
                                <div class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">за штуку</div>
                            </div>
                        </div>

                        <div class="mt-2 flex flex-wrap gap-2 text-[11px]">
                            <span class="chip">Мин. {{ $offer->min_quantity }} шт.</span>
                            <span class="chip">Макс. {{ $offer->max_quantity }} шт.</span>
                            @if($offer->bulk_discount_percent > 0)
                                <span class="chip border-amber-200 bg-amber-50 text-amber-700">Опт −{{ rtrim(rtrim(number_format((float) $offer->bulk_discount_percent, 1, ',', ' '), '0'), ',') }}%</span>
                            @endif
                            @foreach($offer->tiers as $tier)
                                <span class="chip">от {{ $tier->min_quantity }} шт. → {{ number_format($tier->price_per_unit, 0, '.', ' ') }} ₽</span>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-stone-400">Поставщики не привязаны.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
