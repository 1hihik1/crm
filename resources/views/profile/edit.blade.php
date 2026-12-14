<x-app-layout>
    @php
        $user = auth()->user();
        $roleLabel = $user->isAdmin() ? 'Администратор' : ($user->isManager() ? 'Менеджер' : ($user->isMechanic() ? 'Механик' : ($user->isClient() ? 'Клиент' : 'Сотрудник')));
    @endphp

    <div class="mb-6">
        <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Аккаунт</div>
        <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Профиль и настройки</h1>
        <p class="mt-1 muted">Измените личные данные, пароль или удалите аккаунт.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[320px_1fr]">
        <aside class="card card-pad h-fit">
            <div class="flex items-center gap-3">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-teal-100 text-xl font-extrabold text-teal-800">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                <div class="min-w-0">
                    <div class="truncate text-base font-extrabold text-stone-900">{{ $user->full_name ?: $user->name }}</div>
                    <div class="text-xs font-semibold text-stone-500">{{ $roleLabel }}</div>
                </div>
            </div>

            <div class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><span class="text-stone-500">Email</span><span class="truncate font-medium text-stone-800">{{ $user->email }}</span></div>
                <div class="flex justify-between gap-3"><span class="text-stone-500">Телефон</span><span class="font-medium text-stone-800">{{ $user->phone ?: '—' }}</span></div>
                @if($user->branch)
                    <div class="flex justify-between gap-3"><span class="text-stone-500">Филиал</span><span class="font-medium text-stone-800">{{ $user->branch->name }}</span></div>
                @endif
                @if($user->isClient())
                    <div class="mt-3 rounded-xl bg-teal-50 p-3 ring-1 ring-teal-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-teal-700">Баланс кошелька</div>
                        <div class="mt-1 text-xl font-extrabold text-teal-900">{{ number_format($user->getBalance(), 2, '.', ' ') }} ₽</div>
                        <a href="{{ route('wallet.index') }}" class="mt-1 inline-flex text-xs font-bold text-teal-700 hover:underline">Пополнить или использовать промокод →</a>
                    </div>
                @endif
            </div>
        </aside>

        <div class="space-y-6">
            <div class="card card-pad">
                <h2 class="section-title">Личные данные</h2>
                <div class="mt-4 max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="section-title">Пароль</h2>
                <div class="mt-4 max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="section-title text-rose-800">Удаление аккаунта</h2>
                <div class="mt-4 max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
