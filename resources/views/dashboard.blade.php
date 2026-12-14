<x-app-layout>
    @php
        $roleLabel = $user->isAdmin() ? 'Администратор' : ($user->isManager() ? 'Менеджер' : ($user->isMechanic() ? 'Механик' : ($user->isClient() ? 'Клиент' : 'Сотрудник')));
        $hour = (int) now()->format('H');
        $greeting = $hour < 6 ? 'Доброй ночи' : ($hour < 12 ? 'Доброе утро' : ($hour < 18 ? 'Добрый день' : 'Добрый вечер'));
    @endphp

    <div class="space-y-6">
        {{-- Приветствие --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">{{ now()->translatedFormat('l, d F Y') }}</div>
                <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">{{ $greeting }}, {{ $user->name }}!</h1>
                <p class="mt-1 muted">{{ $user->isClient() ? 'Ваш автомобиль и записи под контролем.' : ($user->isMechanic() ? 'Ваши записи и заказы на сегодня.' : 'Сводка по автосервису и текущим записям.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge bg-teal-100 text-teal-800">{{ $roleLabel }}</span>
                @if($user->branch)
                    <span class="chip"><x-icon name="building" class="h-3.5 w-3.5" /> {{ $user->branch->name }}</span>
                @endif
            </div>
        </div>

        {{-- КЛИЕНТ --}}
        @if($user->isClient())
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1.4fr_1fr]">
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-800 via-teal-700 to-emerald-800 p-6 text-white shadow-lg">
                    <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="relative flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-100/80">Кошелёк автосервиса</div>
                            <div class="mt-2 text-4xl font-extrabold tracking-tight">{{ number_format($user->getBalance(), 2, '.', ' ') }} ₽</div>
                            <div class="mt-2 flex flex-wrap gap-2 text-xs text-teal-100/80">
                                <span class="rounded-full bg-white/10 px-2.5 py-1">Скидка {{ $user->discount }}%</span>
                                <span class="rounded-full bg-white/10 px-2.5 py-1">Промокодов: {{ $clientPromoCount ?? 0 }}</span>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-teal-800 hover:bg-teal-50"><x-icon name="calendar" class="h-4 w-4" /> Записаться</a>
                            <a href="{{ route('wallet.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/30 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/10"><x-icon name="wallet" class="h-4 w-4" /> Пополнить</a>
                        </div>
                    </div>
                </div>

                <div class="card card-pad">
                    <div class="flex items-center justify-between">
                        <h2 class="section-title">Ближайшая запись</h2>
                        <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Все →</a>
                    </div>
                    @php $next = ($clientUpcoming ?? collect())->first(); @endphp
                    @if($next)
                        <div class="mt-3 rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-100">
                            <div class="flex items-center justify-between gap-2">
                                <span class="badge {{ \App\Models\Order::statusColor($next->status) }}">{{ \App\Models\Order::statusLabel($next->status) }}</span>
                                <span class="text-xs font-bold text-stone-500">#{{ $next->id }}</span>
                            </div>
                            <div class="mt-2 text-lg font-extrabold text-stone-900">{{ $next->ordered_at?->translatedFormat('d F, H:i') }}</div>
                            <div class="mt-1 text-sm text-stone-600">{{ $next->employee?->full_name ?? 'Мастер уточняется' }} @if($next->branch)· {{ $next->branch->name }}@endif</div>
                            <div class="mt-1 text-xs text-stone-400">{{ $next->car?->brand }} {{ $next->car?->model }} · {{ $next->items->where('type', 'service')->map(fn ($i) => $i->service?->name)->filter()->join(', ') }}</div>
                            <a href="{{ route('orders.detail', $next->id) }}" class="mt-3 inline-flex text-xs font-bold text-teal-700 hover:underline">Подробнее о записи →</a>
                        </div>
                    @else
                        <div class="mt-3 rounded-2xl border border-dashed border-stone-200 py-8 text-center">
                            <x-icon name="calendar" class="mx-auto h-8 w-8 text-stone-300" />
                            <p class="mt-2 text-sm text-stone-400">Записей пока нет</p>
                            <a href="{{ route('booking.index') }}" class="mt-2 inline-flex text-xs font-bold text-teal-700 hover:underline">Записаться онлайн →</a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="card card-pad">
                    <div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-700"><x-icon name="car" class="h-4 w-4" /></span><h2 class="text-sm font-bold text-stone-800">Мои автомобили</h2></div>
                    <div class="mt-3 space-y-2">
                        @forelse($clientCars ?? [] as $car)
                            <a href="{{ route('cars.detail', $car->id) }}" class="flex items-center justify-between rounded-xl bg-stone-50 px-3 py-2 text-sm ring-1 ring-stone-100 hover:bg-stone-100">
                                <span class="font-semibold text-stone-800">{{ $car->brand }} {{ $car->model }}</span>
                                <span class="text-xs text-stone-400">{{ $car->license_plate ?: $car->year }}</span>
                            </a>
                        @empty
                            <p class="text-sm text-stone-400">Автомобилей нет</p>
                        @endforelse
                    </div>
                    <a href="{{ route('cars.index') }}" class="mt-3 inline-flex text-xs font-bold text-teal-700 hover:underline">Управлять гаражом →</a>
                </div>

                <div class="card card-pad">
                    <div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><x-icon name="sparkles" class="h-4 w-4" /></span><h2 class="text-sm font-bold text-stone-800">Рекомендации</h2></div>
                    <div class="mt-3 space-y-2">
                        @forelse($clientRecommendations ?? [] as $recommendation)
                            <a href="{{ route('cars.detail', $recommendation->car_id) }}" class="block rounded-xl border border-stone-100 px-3 py-2 hover:bg-stone-50">
                                <div class="text-xs font-bold text-stone-800">{{ $recommendation->title }}</div>
                                <div class="mt-0.5 text-[11px] text-stone-400">{{ $recommendation->car?->brand }} {{ $recommendation->car?->model }} · {{ $recommendation->created_at->format('d.m.Y') }}</div>
                            </a>
                        @empty
                            <p class="text-sm text-stone-400">Пока нет рекомендаций</p>
                        @endforelse
                    </div>
                </div>

                <div class="card card-pad">
                    <div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-50 text-violet-700"><x-icon name="clipboard" class="h-4 w-4" /></span><h2 class="text-sm font-bold text-stone-800">Активные заказы</h2></div>
                    <div class="mt-3 space-y-2">
                        @forelse($clientActiveOrders ?? [] as $order)
                            <a href="{{ route('orders.detail', $order->id) }}" class="block rounded-xl border-l-4 border-teal-500 bg-teal-50/60 px-3 py-2">
                                <div class="flex items-center justify-between"><span class="text-xs font-bold text-stone-800">#{{ $order->id }}</span><span class="text-[10px] font-semibold text-teal-700">{{ \App\Models\Order::statusLabel($order->status) }}</span></div>
                                <div class="mt-0.5 text-[11px] text-stone-500">{{ $order->ordered_at?->format('d.m.Y H:i') }} · {{ number_format($order->total_amount, 0, '.', ' ') }} ₽</div>
                            </a>
                        @empty
                            <p class="text-sm text-stone-400">Активных заказов нет</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-stone-100 p-5">
                    <h2 class="section-title">История заказов</h2>
                    <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Все заказы →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>№</th><th>Дата</th><th>Авто</th><th>Статус</th><th>Оплата</th><th class="text-right">Сумма</th></tr></thead>
                        <tbody>
                            @forelse(($clientOrders ?? collect())->take(8) as $order)
                                <tr>
                                    <td><a href="{{ route('orders.detail', $order->id) }}" class="font-bold text-teal-700 hover:underline">#{{ $order->id }}</a></td>
                                    <td class="text-stone-500">{{ $order->ordered_at?->format('d.m.Y H:i') }}</td>
                                    <td class="text-stone-700">{{ $order->car?->brand }} {{ $order->car?->model }}</td>
                                    <td><span class="badge {{ \App\Models\Order::statusColor($order->status) }}">{{ \App\Models\Order::statusLabel($order->status) }}</span></td>
                                    <td class="text-xs text-stone-500">{{ \App\Models\Order::paymentStatusLabel($order->payment_status) }}</td>
                                    <td class="text-right font-bold">{{ number_format($order->total_amount, 0, '.', ' ') }} ₽</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-stone-400">Заказов пока нет</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- АДМИН --}}
        @if($user->isAdmin())
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                <div class="stat"><div class="stat-label">Пользователи</div><div class="stat-value">{{ $usersCount ?? 0 }}</div><div class="mt-1 text-[11px] text-stone-400">{{ $clientsCount ?? 0 }} клиентов · {{ $employeesCount ?? 0 }} сотрудников</div></div>
                <div class="stat"><div class="stat-label">Заказы</div><div class="stat-value text-teal-700">{{ $ordersCount ?? 0 }}</div><div class="mt-1 text-[11px] text-stone-400">{{ $activeOrders ?? 0 }} активных · {{ $ordersToday ?? 0 }} сегодня</div></div>
                <div class="stat"><div class="stat-label">Выручка за месяц</div><div class="stat-value text-emerald-700">{{ number_format($revenueMonth ?? 0, 0, '.', ' ') }} ₽</div><div class="mt-1 text-[11px] text-stone-400">всего {{ number_format($paymentsTotal ?? 0, 0, '.', ' ') }} ₽</div></div>
                <div class="stat"><div class="stat-label">Запчасти</div><div class="stat-value text-amber-700">{{ $partsCount ?? 0 }}</div><div class="mt-1 text-[11px] text-rose-500">{{ $lowStockCount ?? 0 }} с малым остатком</div></div>
                <div class="stat"><div class="stat-label">Филиалы</div><div class="stat-value">{{ $branchesCount ?? 0 }}</div><div class="mt-1 text-[11px] text-stone-400">{{ $suppliersCount ?? 0 }} поставщиков</div></div>
                <div class="stat"><div class="stat-label">Боксы заняты</div><div class="stat-value text-sky-700">{{ $busyWorkplaces ?? 0 }}/{{ $totalWorkplaces ?? 0 }}</div><div class="mt-1 text-[11px] text-stone-400">сейчас в работе</div></div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach($branches ?? [] as $branch)
                    <div class="card card-pad">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-2"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-700"><x-icon name="building" class="h-4 w-4" /></span><div><div class="text-sm font-bold text-stone-900">{{ $branch->name }}</div><div class="text-[11px] text-stone-400">{{ $branch->address }}</div></div></div>
                            <span class="badge bg-stone-100 text-stone-600">{{ $branch->working_hours }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-stone-500">
                            <span class="chip">{{ $branch->workplaces_count }} боксов</span>
                            <span class="chip">{{ $branch->mechanics_count }} механиков</span>
                            <span class="chip">{{ $branch->managers_count }} менеджер</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <div class="card overflow-hidden xl:col-span-2">
                    <div class="flex items-center justify-between border-b border-stone-100 p-5"><h2 class="section-title">Последние заказы</h2><a href="{{ route('orders.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Все →</a></div>
                    <div class="overflow-x-auto">
                        <table class="table-modern">
                            <thead><tr><th>№</th><th>Клиент</th><th>Авто</th><th>Статус</th><th class="text-right">Сумма</th></tr></thead>
                            <tbody>
                                @forelse($recentOrders ?? [] as $order)
                                    <tr>
                                        <td><a href="{{ route('orders.detail', $order->id) }}" class="font-bold text-teal-700 hover:underline">#{{ $order->id }}</a></td>
                                        <td class="text-stone-700">{{ $order->client?->full_name }}</td>
                                        <td class="text-stone-500">{{ $order->car?->brand }} {{ $order->car?->model }}</td>
                                        <td><span class="badge {{ \App\Models\Order::statusColor($order->status) }}">{{ \App\Models\Order::statusLabel($order->status) }}</span></td>
                                        <td class="text-right font-bold">{{ number_format($order->total_amount, 0, '.', ' ') }} ₽</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-stone-400">Заказов нет</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="card card-pad">
                        <h2 class="section-title">Ближайшие записи</h2>
                        <div class="mt-3 space-y-2">
                            @forelse($upcomingBookings ?? [] as $booking)
                                <a href="{{ route('orders.detail', $booking->id) }}" class="block rounded-xl border border-stone-100 px-3 py-2 hover:bg-stone-50">
                                    <div class="flex items-center justify-between text-xs"><span class="font-bold text-stone-800">{{ $booking->ordered_at?->format('d.m H:i') }}</span><span class="text-stone-400">{{ $booking->branch?->name }}</span></div>
                                    <div class="mt-0.5 text-[11px] text-stone-500">{{ $booking->client?->name }} · {{ $booking->employee?->name }} · {{ $booking->car?->brand }} {{ $booking->car?->model }}</div>
                                </a>
                            @empty
                                <p class="text-sm text-stone-400">Будущих записей нет</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="card card-pad">
                        <h2 class="section-title">Быстрые действия</h2>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs font-semibold">
                            <a href="{{ route('users.index') }}" class="rounded-xl bg-teal-700 px-3 py-2.5 text-center text-white hover:bg-teal-800">Пользователи</a>
                            <a href="{{ route('branches.index') }}" class="rounded-xl bg-stone-800 px-3 py-2.5 text-center text-white hover:bg-stone-900">Филиалы</a>
                            <a href="{{ route('parts.index') }}" class="rounded-xl border border-stone-200 px-3 py-2.5 text-center text-stone-600 hover:bg-stone-50">Запчасти</a>
                            <a href="{{ route('promo.index') }}" class="rounded-xl border border-stone-200 px-3 py-2.5 text-center text-stone-600 hover:bg-stone-50">Промокоды</a>
                            <a href="{{ route('purchases.index') }}" class="col-span-2 rounded-xl border border-stone-200 px-3 py-2.5 text-center text-stone-600 hover:bg-stone-50">Закупки у поставщиков</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- МЕНЕДЖЕР --}}
        @if($user->isEmployee() && $user->isManager())
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-2xl bg-gradient-to-br from-emerald-700 to-teal-800 p-5 text-white shadow-sm"><div class="text-xs text-emerald-100/90">Выручка за сегодня</div><div class="mt-2 text-2xl font-extrabold">{{ number_format($revenueDay ?? 0, 0, '.', ' ') }} ₽</div></div>
                <div class="rounded-2xl bg-gradient-to-br from-teal-700 to-teal-900 p-5 text-white shadow-sm"><div class="text-xs text-teal-100/90">За неделю</div><div class="mt-2 text-2xl font-extrabold">{{ number_format($revenueWeek ?? 0, 0, '.', ' ') }} ₽</div></div>
                <div class="rounded-2xl bg-gradient-to-br from-stone-700 to-stone-900 p-5 text-white shadow-sm"><div class="text-xs text-stone-300">За месяц</div><div class="mt-2 text-2xl font-extrabold">{{ number_format($revenueMonth ?? 0, 0, '.', ' ') }} ₽</div></div>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="card card-pad">
                    <h2 class="section-title">Заказы по статусам <span class="text-sm font-normal text-stone-400">всего {{ $totalOrders ?? 0 }}</span></h2>
                    <div class="mt-3 space-y-2">
                        @forelse($ordersByStatus ?? [] as $status => $count)
                            <div class="flex items-center justify-between rounded-lg bg-stone-50 px-3 py-2 text-sm">
                                <span class="flex items-center gap-2"><span class="badge {{ \App\Models\Order::statusColor($status) }}">{{ \App\Models\Order::statusLabel($status) }}</span></span>
                                <span class="font-bold text-stone-800">{{ $count }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-stone-400">Нет данных</p>
                        @endforelse
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title">Занятость боксов</h2>
                    <div class="mt-3 space-y-2">
                        @foreach($workplaceOccupancy ?? [] as $row)
                            <div class="flex items-center justify-between rounded-lg px-3 py-2 text-sm {{ $row['busy'] ? 'bg-rose-50' : 'bg-emerald-50' }}">
                                <span class="text-stone-700">{{ $row['workplace']->room?->name }} · {{ $row['workplace']->name }}</span>
                                @if($row['busy'])
                                    <a href="{{ route('orders.detail', $row['order']->id) }}" class="text-xs font-bold text-rose-700 hover:underline">Занят #{{ $row['order']->id }}</a>
                                @else
                                    <span class="text-xs font-semibold text-emerald-700">Свободен</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 p-5">
                        <h2 class="section-title">Сотрудники и прогресс</h2>
                        <form method="GET" action="{{ route('dashboard') }}" class="flex gap-2 text-sm">
                            <select name="position" class="rounded-lg border-stone-300 text-xs" onchange="this.form.submit()">
                                <option value="all" @selected(($employeePositionFilter ?? 'all') === 'all')>Все должности</option>
                                <option value="manager" @selected(($employeePositionFilter ?? '') === 'manager')>Менеджеры</option>
                                <option value="mechanic" @selected(($employeePositionFilter ?? '') === 'mechanic')>Механики</option>
                            </select>
                            <select name="sort" class="rounded-lg border-stone-300 text-xs" onchange="this.form.submit()">
                                <option value="completed" @selected(($employeeSort ?? 'completed') === 'completed')>По завершённым</option>
                                <option value="active" @selected(($employeeSort ?? '') === 'active')>По активным</option>
                                <option value="revenue" @selected(($employeeSort ?? '') === 'revenue')>По выручке</option>
                                <option value="name" @selected(($employeeSort ?? '') === 'name')>По имени</option>
                            </select>
                        </form>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-modern">
                            <thead><tr><th>Сотрудник</th><th>Должность</th><th class="text-center">Активных</th><th class="text-center">Завершено</th><th class="text-right">Выручка</th></tr></thead>
                            <tbody>
                                @forelse($employeeRows ?? [] as $row)
                                    <tr>
                                        <td class="font-medium text-stone-800">{{ $row['employee']->full_name }}</td>
                                        <td class="text-xs text-stone-500">{{ $row['employee']->staff_role === 'mechanic' ? 'Механик' : ($row['employee']->staff_role === 'manager' ? 'Менеджер' : $row['employee']->position) }}</td>
                                        <td class="text-center">{{ $row['active_count'] }}</td>
                                        <td class="text-center font-bold">{{ $row['completed_count'] }}</td>
                                        <td class="text-right">{{ number_format($row['revenue'], 0, '.', ' ') }} ₽</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-stone-400">Сотрудников нет</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title text-rose-800">Критический остаток запчастей</h2>
                    <div class="mt-3 space-y-2">
                        @forelse($lowStockParts ?? [] as $part)
                            <div class="flex items-center justify-between rounded-lg bg-rose-50/60 px-3 py-2 text-sm">
                                <span class="text-stone-700">{{ $part->name }}</span>
                                <span class="font-bold text-rose-600">{{ (int) ($part->stock_qty ?? 0) }} шт.</span>
                            </div>
                        @empty
                            <p class="text-sm text-stone-400">Все позиции в норме</p>
                        @endforelse
                    </div>
                    <a href="{{ route('parts.index') }}" class="mt-3 inline-flex text-xs font-bold text-teal-700 hover:underline">Каталог запчастей →</a>
                </div>
            </div>
        @endif

        {{-- МЕХАНИК --}}
        @if($user->isMechanic())
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <div class="card card-pad xl:col-span-2">
                    <div class="flex items-center justify-between">
                        <h2 class="section-title">Расписание на сегодня</h2>
                        <span class="chip">{{ now()->translatedFormat('d F') }}</span>
                    </div>
                    <div class="mt-3 space-y-2">
                        @forelse($mechanicToday ?? [] as $order)
                            <a href="{{ route('orders.detail', $order->id) }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-stone-100 px-3 py-2.5 hover:bg-stone-50">
                                <span class="w-14 shrink-0 text-sm font-extrabold text-teal-800">{{ $order->ordered_at?->format('H:i') }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-stone-800">{{ $order->car?->brand }} {{ $order->car?->model }} · {{ $order->car?->license_plate }}</span>
                                    <span class="block text-[11px] text-stone-400">{{ $order->client?->full_name }} · {{ $order->branch?->name }} · {{ $order->workplace?->name ?? 'бокс не назначен' }}</span>
                                </span>
                                <span class="badge {{ \App\Models\Order::statusColor($order->status) }}">{{ \App\Models\Order::statusLabel($order->status) }}</span>
                            </a>
                        @empty
                            <p class="rounded-xl border border-dashed border-stone-200 py-8 text-center text-sm text-stone-400">На сегодня записей нет</p>
                        @endforelse
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title">Мои заказы в работе</h2>
                    <div class="mt-3 space-y-2">
                        @forelse($mechanicActive ?? [] as $order)
                            <a href="{{ route('orders.detail', $order->id) }}" class="block rounded-xl border border-amber-100 bg-amber-50/60 px-3 py-2 hover:bg-amber-50">
                                <div class="flex items-center justify-between"><span class="text-sm font-bold text-stone-800">#{{ $order->id }}</span><span class="text-[10px] font-bold text-amber-700">{{ $order->workplace?->name }}</span></div>
                                <div class="mt-0.5 text-[11px] text-stone-500">{{ $order->car?->brand }} {{ $order->car?->model }} · {{ $order->client?->name }}</div>
                            </a>
                        @empty
                            <p class="text-sm text-stone-400">Нет активных назначений</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="card card-pad">
                    <h2 class="section-title">Ближайшие записи</h2>
                    <div class="mt-3 space-y-2">
                        @forelse($mechanicUpcoming ?? [] as $order)
                            <a href="{{ route('orders.detail', $order->id) }}" class="flex items-center justify-between rounded-xl border border-stone-100 px-3 py-2 text-sm hover:bg-stone-50">
                                <span><span class="font-semibold text-stone-800">{{ $order->ordered_at?->format('d.m H:i') }}</span> · {{ $order->car?->brand }} {{ $order->car?->model }}</span>
                                <span class="text-[11px] text-stone-400">{{ $order->branch?->name }}</span>
                            </a>
                        @empty
                            <p class="text-sm text-stone-400">Будущих записей нет</p>
                        @endforelse
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title">Очередь (принятые)</h2>
                    <div class="mt-3 space-y-2">
                        @forelse($mechanicQueue ?? [] as $order)
                            <a href="{{ route('orders.detail', $order->id) }}" class="block rounded-xl border border-sky-100 bg-sky-50/50 px-3 py-2 text-sm hover:bg-sky-50">
                                <span class="font-bold text-stone-800">#{{ $order->id }}</span> · {{ $order->client?->full_name }} · {{ $order->car?->license_plate }}
                            </a>
                        @empty
                            <p class="text-sm text-stone-400">Очередь пуста</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-stone-100 p-5"><h2 class="section-title">Недавно завершённые мной</h2></div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>№</th><th>Авто</th><th>Дата</th><th class="text-right">Сумма</th></tr></thead>
                        <tbody>
                            @forelse($mechanicCompleted ?? [] as $order)
                                <tr>
                                    <td><a href="{{ route('orders.detail', $order->id) }}" class="font-bold text-teal-700 hover:underline">#{{ $order->id }}</a></td>
                                    <td>{{ $order->car?->brand }} {{ $order->car?->model }}</td>
                                    <td class="text-stone-500">{{ $order->completed_at?->format('d.m.Y') }}</td>
                                    <td class="text-right font-bold">{{ number_format($order->total_amount, 0, '.', ' ') }} ₽</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-stone-400">Пока нет завершённых</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Прочие сотрудники --}}
        @if($user->isEmployee() && ! $user->isManager() && ! $user->isMechanic())
            <div class="card card-pad">
                <h2 class="section-title">Рабочий стол сотрудника</h2>
                <p class="mt-1 muted">Откройте заказы или записи, чтобы начать работу.</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('orders.index') }}" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white">Заказы</a>
                    <a href="{{ route('booking.index') }}" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-600">Записаться</a>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
