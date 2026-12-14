@php
    $priority = ['oil', 'tires', 'brakes', 'detailing', 'diagnostics', 'engine'];
    $featured = $services->sortBy(function ($service) use ($priority) {
        $index = array_search($service->category, $priority, true);
        return $index === false ? 99 : $index;
    })->take(4);

    $branchMarkers = $branches->values()->map(fn ($branch, $index) => [
        'number' => $index + 1,
        'name' => $branch->name,
        'address' => $branch->full_address,
        'phone' => $branch->phone,
        'hours' => $branch->working_hours,
        'email' => $branch->email,
        'description' => $branch->description,
        'lat' => (float) ($branch->latitude ?? 51.5336),
        'lng' => (float) ($branch->longitude ?? 46.0343),
    ]);

    $bookingUrl = auth()->check()
        ? (auth()->user()->isClient() ? route('booking.index') : route('dashboard'))
        : route('login');
@endphp

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'АвтоМастер') }} — автосервис в Саратове</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f4f6f2] text-stone-800 antialiased">
    <header class="sticky top-0 z-50 border-b border-stone-200/70 bg-[#f4f6f2]/85 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="/" class="flex items-center gap-2.5 font-extrabold tracking-tight text-stone-900">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-teal-600 to-emerald-700 text-white shadow-sm">
                    <x-icon name="wrench" class="h-5 w-5" />
                </span>
                <span>Авто<span class="text-teal-700">Мастер</span></span>
            </a>
            <nav class="hidden items-center gap-1 text-sm md:flex">
                <a href="#services" class="rounded-lg px-3 py-2 font-medium text-stone-600 hover:bg-white hover:text-stone-900">Услуги</a>
                <a href="#branches" class="rounded-lg px-3 py-2 font-medium text-stone-600 hover:bg-white hover:text-stone-900">Филиалы</a>
                <a href="#contacts" class="rounded-lg px-3 py-2 font-medium text-stone-600 hover:bg-white hover:text-stone-900">Контакты</a>
            </nav>
            <nav class="flex items-center gap-2 text-sm">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-teal-700 px-4 py-2 font-semibold text-white hover:bg-teal-800">Личный кабинет</a>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-xl border border-stone-300 px-4 py-2 font-semibold text-stone-700 hover:border-teal-500 hover:text-teal-700 sm:inline-flex">Вход</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-xl bg-teal-700 px-4 py-2 font-semibold text-white hover:bg-teal-800">Регистрация</a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    {{-- Первый экран --}}
    <section class="relative overflow-hidden">
        <div class="absolute -left-32 top-8 h-80 w-80 rounded-full bg-teal-200/40 blur-3xl"></div>
        <div class="absolute -right-24 top-32 h-72 w-72 rounded-full bg-amber-200/30 blur-3xl"></div>

        <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 pb-14 pt-12 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:pb-20 lg:pt-16">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full border border-teal-200 bg-white/70 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-teal-700">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Саратов · 3 филиала
                </div>
                <h1 class="mt-5 text-4xl font-extrabold leading-[1.08] tracking-tight text-stone-900 sm:text-5xl xl:text-[3.4rem]">
                    Автосервис,<br>в который<br><span class="relative inline-block text-teal-700">возвращаются
                        <svg class="absolute -bottom-1 left-0 h-2.5 w-full text-amber-400/70" viewBox="0 0 200 10" preserveAspectRatio="none"><path d="M2 7 C 50 2, 150 2, 198 6" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                    </span>
                </h1>
                <p class="mt-5 max-w-md text-base leading-relaxed text-stone-500">
                    Пригоняете машину — мы берём на себя остальное. А история ремонтов, чеки и советы механика остаются в вашем кабинете.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-teal-700/20 hover:bg-teal-800">
                            <x-icon name="calendar" class="h-4 w-4" /> Записаться онлайн
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-teal-700/20 hover:bg-teal-800">
                            <x-icon name="calendar" class="h-4 w-4" /> Записаться онлайн
                        </a>
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl border border-stone-300 bg-white/60 px-6 py-3 text-sm font-semibold text-stone-700 hover:border-teal-400 hover:text-teal-700">Войти</a>
                    @endauth
                </div>
                <div class="mt-8 flex flex-wrap gap-7 text-sm">
                    <div><div class="text-2xl font-extrabold text-stone-900">{{ $branches->count() }}</div><div class="text-xs text-stone-500">филиала в городе</div></div>
                    <div><div class="text-2xl font-extrabold text-stone-900">{{ $services->count() }}</div><div class="text-xs text-stone-500">услуг в прайсе</div></div>
                    <div><div class="text-2xl font-extrabold text-stone-900">{{ $mechanicsCount ?? 0 }}</div><div class="text-xs text-stone-500">мастеров на выбор</div></div>
                </div>
            </div>

            {{-- Иллюстрация автомобиля --}}
            <div class="relative">
                <div class="relative overflow-hidden rounded-[2rem] border border-stone-200 bg-gradient-to-br from-[#e7efe9] via-white to-[#f7f1e6] p-4 shadow-2xl shadow-stone-900/5 sm:p-6">
                    <div class="flex items-center justify-between">
                        <span class="rounded-full bg-white/80 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-stone-500 ring-1 ring-stone-200">Наш сервис</span>
                        <span class="flex items-center gap-1.5 rounded-full bg-teal-700 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> Онлайн-запись</span>
                    </div>

                    <svg viewBox="0 0 640 380" class="mt-2 w-full" role="img" aria-label="Иллюстрация автомобиля в автосервисе">
                        <defs>
                            <linearGradient id="carBody" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#0f766e" />
                                <stop offset="100%" stop-color="#115e59" />
                            </linearGradient>
                            <linearGradient id="carGlass" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#dbeceb" />
                                <stop offset="100%" stop-color="#a7cfcb" />
                            </linearGradient>
                            <linearGradient id="ground" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#dfe6dc" />
                                <stop offset="100%" stop-color="#eef1e9" />
                            </linearGradient>
                        </defs>

                        <rect x="20" y="292" width="600" height="58" rx="29" fill="url(#ground)" />
                        <path d="M70 292 H570" stroke="#cbd5c6" stroke-width="3" stroke-linecap="round" />
                        <path d="M105 310 H205 M255 310 H385 M435 310 H535" stroke="#ffffff" stroke-width="5" stroke-linecap="round" opacity="0.8" />

                        <ellipse cx="330" cy="292" rx="235" ry="18" fill="#1f2937" opacity="0.10" />

                        {{-- Кузов --}}
                        <path d="M104 250
                                 C 104 218, 130 204, 165 198
                                 L 236 184
                                 C 258 146, 300 126, 352 124
                                 C 410 122, 452 142, 478 178
                                 L 512 190
                                 C 548 200, 560 218, 560 246
                                 C 561 264, 550 274, 530 274
                                 L 136 274
                                 C 114 274, 103 266, 104 250 Z"
                              fill="url(#carBody)" />
                        {{-- Нижняя юбка --}}
                        <path d="M120 262 H548 C 542 274, 530 278, 512 278 H 150 C 132 278, 122 272, 120 262 Z" fill="#0b4f4a" />

                        {{-- Стёкла --}}
                        <path d="M252 182 L 300 142 C 312 132, 326 130, 344 130 L 352 182 Z" fill="url(#carGlass)" />
                        <path d="M364 130 C 402 130, 430 144, 450 170 L 410 182 L 366 182 Z" fill="url(#carGlass)" />
                        <path d="M252 182 L 352 182 L 352 130 C 326 130, 306 140, 296 150 Z" fill="#ffffff" opacity="0.12" />

                        {{-- Двери --}}
                        <path d="M356 186 V 262" stroke="#0b4f4a" stroke-width="2.5" opacity="0.55" />
                        <path d="M254 186 V 262" stroke="#0b4f4a" stroke-width="2.5" opacity="0.55" />
                        <rect x="278" y="216" width="30" height="7" rx="3.5" fill="#e7f0ec" opacity="0.9" />
                        <rect x="386" y="216" width="30" height="7" rx="3.5" fill="#e7f0ec" opacity="0.9" />

                        {{-- Фары и бампер --}}
                        <path d="M110 224 C 128 220, 142 222, 150 230 L 146 242 C 134 238, 120 238, 110 240 Z" fill="#fde68a" />
                        <path d="M552 224 C 540 220, 528 222, 520 228 L 524 240 C 534 236, 544 236, 554 240 Z" fill="#fca5a5" />
                        <rect x="100" y="248" width="24" height="10" rx="5" fill="#0b4f4a" />
                        <rect x="548" y="248" width="24" height="10" rx="5" fill="#0b4f4a" />

                        {{-- Колёса --}}
                        <g>
                            <circle cx="196" cy="278" r="52" fill="#1f2937" />
                            <circle cx="196" cy="278" r="34" fill="#d6ddd4" />
                            <circle cx="196" cy="278" r="20" fill="#9aa79a" />
                            <circle cx="196" cy="278" r="8" fill="#5f6f61" />
                            <path d="M196 244 V 312 M162 278 H 230 M172 254 L 220 302 M220 254 L 172 302" stroke="#b6c0b3" stroke-width="3" />
                        </g>
                        <g>
                            <circle cx="468" cy="278" r="52" fill="#1f2937" />
                            <circle cx="468" cy="278" r="34" fill="#d6ddd4" />
                            <circle cx="468" cy="278" r="20" fill="#9aa79a" />
                            <circle cx="468" cy="278" r="8" fill="#5f6f61" />
                            <path d="M468 244 V 312 M434 278 H 502 M444 254 L 492 302 M492 254 L 444 302" stroke="#b6c0b3" stroke-width="3" />
                        </g>

                        {{-- Блики --}}
                        <path d="M170 210 C 240 196, 330 178, 430 186" stroke="#ffffff" stroke-width="5" stroke-linecap="round" opacity="0.22" />
                    </svg>

                    <div class="mt-3 grid grid-cols-3 gap-2">
                        <div class="rounded-xl bg-white/80 p-2.5 text-center ring-1 ring-stone-200/70">
                            <div class="text-lg font-extrabold text-stone-900">{{ $branches->count() }}</div>
                            <div class="text-[10px] font-semibold text-stone-400">филиала</div>
                        </div>
                        <div class="rounded-xl bg-white/80 p-2.5 text-center ring-1 ring-stone-200/70">
                            <div class="text-lg font-extrabold text-stone-900">{{ $mechanicsCount ?? 0 }}</div>
                            <div class="text-[10px] font-semibold text-stone-400">мастеров</div>
                        </div>
                        <div class="rounded-xl bg-white/80 p-2.5 text-center ring-1 ring-stone-200/70">
                            <div class="text-lg font-extrabold text-stone-900">20<small class="text-xs"> мин</small></div>
                            <div class="text-[10px] font-semibold text-stone-400">перерыв на бокс</div>
                        </div>
                    </div>

                    <div class="mt-2 flex items-center justify-between rounded-xl bg-white/80 px-3 py-2 ring-1 ring-stone-200/70">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Работаем</span>
                        <span class="text-xs font-extrabold text-stone-900">Пн–Сб · 9:00–20:00</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Услуги --}}
    <section id="services" class="border-y border-stone-200 bg-white py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Прайс</div>
                    <h2 class="mt-1 text-3xl font-extrabold text-stone-900">Чаще всего приезжают за</h2>
                </div>
                <div class="text-right">
                    <div class="text-sm font-semibold text-stone-500">Всего в прайсе</div>
                    <div class="text-3xl font-extrabold text-teal-800">{{ $services->count() }} <span class="text-base font-semibold text-stone-400">услуг</span></div>
                </div>
            </div>

            <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($featured as $service)
                    <article class="group flex flex-col rounded-2xl border border-stone-200 bg-[#fbfcfa] p-5 transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-lg hover:shadow-teal-900/5">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
                                <x-icon :name="match($service->category) { 'oil' => 'oil', 'tires' => 'tire', 'brakes' => 'brake', 'detailing' => 'sparkles', 'diagnostics' => 'check', 'engine' => 'engine', default => 'wrench' }" class="h-4 w-4" />
                            </span>
                            <span class="text-sm font-extrabold text-teal-800">{{ number_format($service->price, 0, '.', ' ') }} ₽</span>
                        </div>
                        <h3 class="mt-3 font-bold leading-tight text-stone-900 group-hover:text-teal-800">{{ $service->name }}</h3>
                        <p class="mt-1 line-clamp-2 flex-1 text-xs leading-relaxed text-stone-500">{{ $service->description }}</p>
                        <div class="mt-3 flex items-center justify-between text-[10px] font-semibold text-stone-400">
                            <span>{{ $service->category_label }}</span>
                            <span class="inline-flex items-center gap-1"><x-icon name="clock" class="h-3 w-3" />{{ $service->duration_label }}</span>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-stone-400">Показали {{ $featured->count() }} из {{ $services->count() }}. Полный прайс доступен при записи.</p>
                <a href="{{ auth()->check() ? route('booking.index') : route('login') }}" class="inline-flex items-center gap-2 rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:border-teal-400 hover:text-teal-700">
                    Посмотреть все услуги <x-icon name="chevron-right" class="h-4 w-4" />
                </a>
            </div>
        </div>
    </section>

    {{-- Филиалы и настоящая карта --}}
    <section id="branches" class="py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Где нас найти</div>
            <h2 class="mt-1 text-3xl font-extrabold text-stone-900">Изучите карту</h2>
            <p class="mt-1 max-w-2xl text-sm text-stone-500">Три филиала в разных районах города. Выберите удобный при записи.</p>

            <div class="mt-7 grid gap-6 lg:grid-cols-[1.15fr_1fr]">
                <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white p-2 shadow-sm">
                    <div id="branches-map" class="h-[380px] w-full rounded-2xl bg-stone-100"></div>
                    <div class="flex items-center justify-between px-3 py-2 text-[11px] text-stone-400">
                        <span>OpenStreetMap · нажмите на метку или карточку филиала</span>
                        <a href="https://www.openstreetmap.org/#map=13/51.5336/46.0343" target="_blank" rel="noopener" class="font-semibold text-teal-700 hover:underline">Открыть карту →</a>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($branches as $branch)
                        <div data-branch-card="{{ $loop->index }}"
                             class="cursor-pointer rounded-2xl border border-stone-200 bg-white p-4 shadow-sm transition hover:border-teal-300 hover:shadow-md">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-700 text-sm font-extrabold text-white">{{ $loop->iteration }}</span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-bold text-stone-900">{{ $branch->name }}</h3>
                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-bold text-stone-500">{{ $branch->working_hours }}</span>
                                    </div>
                                    <p class="mt-0.5 text-sm text-stone-500">{{ $branch->full_address }}</p>
                                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-400">
                                        @if($branch->phone)<span>{{ $branch->phone }}</span>@endif
                                        <span class="font-semibold text-teal-700">показать на карте</span>
                                    </div>

                                    <div data-branch-details class="mt-3 hidden rounded-xl bg-stone-50 p-3 text-xs text-stone-500 ring-1 ring-stone-100">
                                        @if($branch->description)
                                            <p class="leading-relaxed">{{ $branch->description }}</p>
                                        @endif
                                        <div class="mt-1.5">Email: {{ $branch->email ?? '—' }}</div>
                                        <div class="mt-0.5">График: {{ $branch->working_hours }}</div>
                                        <a href="{{ $bookingUrl }}" onclick="event.stopPropagation()" class="mt-2 inline-flex font-bold text-teal-700 hover:underline">Записаться в этот филиал →</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Контакты --}}
    <section id="contacts" class="border-t border-stone-200 bg-white py-14">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 sm:px-6 md:grid-cols-[1fr_0.9fr]">
            <div>
                <h2 class="text-3xl font-extrabold text-stone-900">Почему к нам возвращаются</h2>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl border border-stone-200 p-4">
                        <x-icon name="calendar" class="h-5 w-5 text-teal-700" />
                        <div class="mt-2 text-sm font-bold text-stone-900">Запись без звонков</div>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">Выбираете услугу, мастера и свободное время онлайн. Слот сразу закрепляется за вами.</p>
                    </div>
                    <div class="rounded-2xl border border-stone-200 p-4">
                        <x-icon name="wallet" class="h-5 w-5 text-teal-700" />
                        <div class="mt-2 text-sm font-bold text-stone-900">Понятный расчёт</div>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">Работа, запчасти, скидки и промокоды видны до подтверждения заказа.</p>
                    </div>
                    <div class="rounded-2xl border border-stone-200 p-4">
                        <x-icon name="shield" class="h-5 w-5 text-teal-700" />
                        <div class="mt-2 text-sm font-bold text-stone-900">История и советы</div>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">Все визиты, чеки и рекомендации механика хранятся в вашем кабинете.</p>
                    </div>
                    <div class="rounded-2xl border border-stone-200 p-4">
                        <x-icon name="users" class="h-5 w-5 text-teal-700" />
                        <div class="mt-2 text-sm font-bold text-stone-900">Живые мастера</div>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">Шиномонтаж, детейлинг, масло, тормоза и диагностика — у каждого направления свой мастер.</p>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-gradient-to-br from-teal-800 to-emerald-900 p-8 text-white shadow-xl">
                <h3 class="text-xl font-extrabold">Запишитесь, когда удобно</h3>
                <p class="mt-2 text-sm leading-relaxed text-teal-100/90">Календарь показывает только реально свободное время. Если слот занят другим клиентом, записаться на него не получится.</p>
                <div class="mt-6 space-y-2 text-sm text-teal-100/80">
                    <div class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4" /> +7 (987) 123-45-67</div>
                    <div class="flex items-center gap-2"><x-icon name="clock" class="h-4 w-4" /> Пн–Сб: 9:00 – 20:00</div>
                    <div class="flex items-center gap-2"><x-icon name="map-pin" class="h-4 w-4" /> г. Саратов, ул. Центральная, 6</div>
                </div>
                @guest
                    <a href="{{ route('register') }}" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-white px-4 py-3 text-sm font-bold text-teal-800 hover:bg-teal-50">Создать аккаунт клиента</a>
                @else
                    <a href="{{ route('booking.index') }}" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-white px-4 py-3 text-sm font-bold text-teal-800 hover:bg-teal-50">Перейти к записи</a>
                @endguest
            </div>
        </div>
    </section>

    <footer class="border-t border-stone-200 py-8 text-center text-sm text-stone-400">
        © {{ date('Y') }} АвтоМастер — автосервис в Саратове
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('branches-map');
            if (!container || typeof L === 'undefined') {
                return;
            }

            const branches = @json($branchMarkers);
            const bookingUrl = @json($bookingUrl);
            const map = L.map(container, { scrollWheelZoom: false }).setView([51.535, 46.015], 12);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(map);

            const markers = [];

            branches.forEach(function (branch) {
                const icon = L.divIcon({
                    className: '',
                    html: '<div style="width:34px;height:34px;border-radius:999px;background:#0f766e;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;border:3px solid #fff;box-shadow:0 8px 20px rgba(15,118,110,.35)">' + branch.number + '</div>',
                    iconSize: [34, 34],
                    iconAnchor: [17, 17],
                });

                const phone = branch.phone
                    ? '<div style="font-size:12px;margin-top:4px;color:#44403c">' + branch.phone + '</div>'
                    : '';

                const marker = L.marker([branch.lat, branch.lng], { icon: icon })
                    .addTo(map)
                    .bindPopup(
                        '<div style="min-width:190px;font-family:Manrope,sans-serif">' +
                            '<div style="font-weight:800;color:#1c1917;font-size:14px">' + branch.name + '</div>' +
                            '<div style="font-size:12px;color:#78716c;margin-top:2px">' + branch.address + '</div>' +
                            phone +
                            '<div style="font-size:11px;color:#0f766e;font-weight:700;margin-top:6px">' + branch.hours + '</div>' +
                            '<a href="' + bookingUrl + '" style="display:inline-block;margin-top:8px;font-size:11px;font-weight:700;color:#0f766e">Записаться →</a>' +
                        '</div>'
                    );

                markers.push(marker);
            });

            window.focusBranch = function (index) {
                const marker = markers[index];
                if (!marker) {
                    return;
                }
                map.flyTo(marker.getLatLng(), 15, { duration: 0.6 });
                marker.openPopup();
            };

            document.querySelectorAll('[data-branch-card]').forEach(function (card) {
                const details = card.querySelector('[data-branch-details]');
                card.addEventListener('click', function () {
                    if (details) {
                        details.classList.toggle('hidden');
                    }
                    window.focusBranch(Number(card.dataset.branchCard));
                });
            });

            if (markers.length) {
                map.fitBounds(L.featureGroup(markers).getBounds(), { padding: [40, 40], maxZoom: 13 });
            }
        });
    </script>
</body>
</html>
