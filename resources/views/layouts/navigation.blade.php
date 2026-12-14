@php
    $mobile = $mobile ?? false;
    $user = auth()->user();
    $isAdmin = $user?->isAdmin() ?? false;
    $isEmployee = $user?->isEmployee() ?? false;
    $isManager = $user?->isManager() ?? false;
    $isMechanic = $user?->isMechanic() ?? false;
    $isClient = $user?->isClient() ?? false;

    $roleLabel = match (true) {
        $isAdmin => 'Администратор',
        $isManager => 'Менеджер',
        $isMechanic => 'Механик',
        $isClient => 'Клиент',
        default => 'Сотрудник',
    };

    $sections = [
        'Сервис' => [
            ['label' => 'Обзор', 'route' => 'dashboard', 'icon' => 'dashboard', 'show' => true],
            ['label' => 'Записаться', 'route' => 'booking.index', 'icon' => 'calendar', 'show' => $isClient],
            ['label' => 'Заказы', 'route' => 'orders.index', 'icon' => 'clipboard', 'show' => true],
            ['label' => 'Автомобили', 'route' => 'cars.index', 'icon' => 'car', 'show' => true],
            ['label' => 'Кошелёк', 'route' => 'wallet.index', 'icon' => 'wallet', 'show' => $isClient],
        ],
        'Управление' => [
            ['label' => 'Запчасти', 'route' => 'parts.index', 'icon' => 'package', 'show' => $isAdmin || $isEmployee],
            ['label' => 'Услуги', 'route' => 'services.index', 'icon' => 'wrench', 'show' => $isAdmin || $isEmployee],
            ['label' => 'Закупки', 'route' => 'purchases.index', 'icon' => 'cart', 'show' => $isAdmin || $isManager],
            ['label' => 'Филиалы', 'route' => 'branches.index', 'icon' => 'building', 'show' => $isAdmin],
            ['label' => 'Пользователи', 'route' => 'users.index', 'icon' => 'users', 'show' => $isAdmin],
            ['label' => 'Промокоды', 'route' => 'promo.index', 'icon' => 'ticket', 'show' => $isAdmin],
        ],
    ];

    $allLinks = collect($sections)->flatten(1)->filter(fn ($i) => $i['show'] && Route::has($i['route']))->values();
@endphp

@if($mobile)
    <div class="flex items-center justify-between">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-gradient-to-br from-teal-600 to-emerald-700 text-white shadow-md shadow-teal-700/20">
                <x-icon name="wrench" class="h-5 w-5" />
            </span>
            <span>
                <span class="block text-base font-extrabold tracking-tight text-stone-900">АвтоМастер</span>
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-stone-400">CRM автосервиса</span>
            </span>
        </a>
        <button type="button" @click="mobileNav = false" class="rounded-xl border border-stone-200 p-2 text-stone-500">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
    </div>

    <div class="mt-5 space-y-5">
        @foreach($sections as $section => $items)
            @php $visible = collect($items)->filter(fn ($i) => $i['show'] && Route::has($i['route'])); @endphp
            @if($visible->isNotEmpty())
                <div>
                    <div class="mb-1 px-2 text-[10px] font-bold uppercase tracking-[0.16em] text-stone-400">{{ $section }}</div>
                    <div class="space-y-1">
                        @foreach($visible as $item)
                            <a href="{{ route($item['route']) }}" class="sidebar-link {{ request()->routeIs($item['route'].'*') ? 'sidebar-link-active' : '' }}">
                                <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="mt-5">
        <livewire:notification-bell />
    </div>

    <div class="mt-3 rounded-2xl bg-stone-50 p-3 ring-1 ring-stone-200/70">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-teal-100 text-sm font-extrabold text-teal-800">{{ mb_strtoupper(mb_substr($user?->name ?? 'U', 0, 1)) }}</div>
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-bold text-stone-900">{{ $user?->full_name ?: $user?->name }}</div>
                <div class="text-[11px] font-semibold text-stone-500">{{ $roleLabel }}</div>
            </div>
        </div>
        <div class="mt-3 flex gap-2">
            <a href="{{ route('profile.edit') }}" class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-stone-200 bg-white px-2 py-1.5 text-xs font-semibold text-stone-600">Профиль</a>
            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                @csrf
                <button type="submit" class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-stone-200 bg-white px-2 py-1.5 text-xs font-semibold text-stone-600">Выход</button>
            </form>
        </div>
    </div>
@else
    <div class="mx-auto flex h-16 max-w-[1400px] items-center gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-teal-600 to-emerald-700 text-white shadow-sm">
                <x-icon name="wrench" class="h-5 w-5" />
            </span>
            <span class="hidden sm:block">
                <span class="block text-[15px] font-extrabold leading-tight tracking-tight text-stone-900">АвтоМастер</span>
                <span class="block text-[9px] font-semibold uppercase tracking-[0.14em] text-stone-400">CRM автосервиса</span>
            </span>
        </a>

        <nav class="hidden min-w-0 flex-1 items-center gap-0.5 overflow-x-auto lg:flex">
            @foreach($allLinks as $item)
                <a href="{{ route($item['route']) }}"
                   class="shrink-0 rounded-lg px-2.5 py-2 text-[13px] font-semibold transition {{ request()->routeIs($item['route'].'*') ? 'bg-teal-50 text-teal-800 ring-1 ring-teal-100' : 'text-stone-500 hover:bg-stone-100 hover:text-stone-800' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1.5">
            <div class="hidden sm:block">
                <livewire:notification-bell />
            </div>

            <div x-data="{ userMenu: false }" @click.outside="userMenu = false" class="relative">
                <button type="button" @click="userMenu = ! userMenu" class="flex items-center gap-2 rounded-xl px-1.5 py-1.5 hover:bg-stone-100">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-teal-100 text-xs font-extrabold text-teal-800">{{ mb_strtoupper(mb_substr($user?->name ?? 'U', 0, 1)) }}</span>
                    <span class="hidden text-left xl:block">
                        <span class="block max-w-[140px] truncate text-xs font-bold text-stone-800">{{ $user?->full_name ?: $user?->name }}</span>
                        <span class="block text-[10px] font-semibold text-stone-400">{{ $roleLabel }}</span>
                    </span>
                    <svg class="hidden h-4 w-4 text-stone-400 xl:block" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                </button>

                <div x-cloak x-show="userMenu" x-transition class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl">
                    <div class="border-b border-stone-100 px-4 py-3">
                        <div class="truncate text-sm font-bold text-stone-900">{{ $user?->full_name ?: $user?->name }}</div>
                        <div class="truncate text-xs text-stone-400">{{ $user?->email }}</div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm text-stone-600 hover:bg-stone-50"><x-icon name="user" class="h-4 w-4" /> Профиль</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="h-4 w-4" /> Выход</button>
                    </form>
                </div>
            </div>

            <button type="button" @click="mobileNav = true" class="rounded-xl border border-stone-200 p-2 text-stone-500 lg:hidden">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
            </button>
        </div>
    </div>
@endif
