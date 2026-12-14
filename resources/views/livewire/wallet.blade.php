<?php

use App\Models\PromoCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $amount = '';
    public string $cardNumber = '';
    public string $cardExpiry = '';
    public string $cardCvc = '';

    public string $step = 'form'; // form | confirm | processing | success | failed
    public bool $showModal = false;
    public string $failureMessage = '';
    public float $successAmount = 0;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isClient(), 403);

        $requested = request('amount');
        if (is_numeric($requested) && (float) $requested > 0) {
            $this->amount = (string) round((float) $requested, 2);
        }
    }

    public function selectPreset(int $value): void
    {
        $this->amount = (string) $value;
    }

    public function openTopup(?float $amount = null): void
    {
        $this->reset(['cardNumber', 'cardExpiry', 'cardCvc', 'failureMessage']);
        $this->resetValidation();
        $this->step = 'form';
        $this->showModal = true;

        if ($amount !== null && $amount > 0) {
            $this->amount = (string) round($amount, 2);
        }
    }

    public function closeTopup(): void
    {
        $this->showModal = false;
        $this->step = 'form';
        $this->reset(['cardNumber', 'cardExpiry', 'cardCvc', 'failureMessage']);
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return [
            'amount' => 'required|numeric|gt:0|max:500000',
            'cardNumber' => ['required', 'string', 'regex:/^(?:\d{4}\s?){4}$/'],
            'cardExpiry' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
            'cardCvc' => ['required', 'string', 'regex:/^\d{3}$/'],
        ];
    }

    protected function messages(): array
    {
        return [
            'amount.required' => 'Введите сумму пополнения.',
            'amount.numeric' => 'Сумма должна быть числом.',
            'amount.gt' => 'Сумма должна быть больше нуля.',
            'amount.max' => 'Максимальная сумма пополнения — 500 000 ₽.',
            'cardNumber.regex' => 'Номер карты должен содержать 16 цифр.',
            'cardExpiry.regex' => 'Срок действия в формате ММ/ГГ.',
            'cardCvc.regex' => 'CVV-код содержит 3 цифры.',
        ];
    }

    public function proceedToConfirm(): void
    {
        $this->validate();

        $expiry = Carbon::createFromFormat('m/y', $this->cardExpiry)->endOfMonth();
        if ($expiry->isPast()) {
            $this->addError('cardExpiry', 'Срок действия карты истёк.');
            return;
        }

        $this->step = 'confirm';
    }

    public function backToForm(): void
    {
        $this->step = 'form';
    }

    public function confirmTopUp(): void
    {
        $this->validate();
        $this->step = 'processing';
    }

    public function finishTopUp(): void
    {
        if ($this->step !== 'processing') {
            return;
        }

        $this->validate();

        $digits = preg_replace('/\D/', '', $this->cardNumber);
        $amount = round((float) $this->amount, 2);

        // Демонстрация ошибки: карта, заканчивающаяся на 0000, отклоняется банком.
        if (str_ends_with($digits, '0000')) {
            $this->failureMessage = 'Банк отклонил платёж. Проверьте данные карты или попробуйте другую карту.';
            $this->step = 'failed';
            return;
        }

        Auth::user()->depositFloat($amount, [
            'type' => 'card_topup',
            'card_last4' => substr($digits, -4),
        ]);

        $this->successAmount = $amount;
        $this->amount = '';
        $this->cardNumber = '';
        $this->cardExpiry = '';
        $this->cardCvc = '';
        $this->step = 'success';
    }

    public function with(): array
    {
        $user = Auth::user();

        return [
            'balance' => $user->getBalance(),
            'promoCodes' => $user->availablePromoCodes()->get()->filter(fn (PromoCode $promo) => $promo->isAvailable()),
            'transactions' => $user->transactions()->latest()->limit(8)->get(),
            'presets' => [500, 1000, 2000, 3000, 5000, 10000],
        ];
    }
}; ?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Финансы</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Кошелёк и промокоды</h1>
            <p class="mt-1 muted">Пополняйте баланс, оплачивайте заказы и используйте персональные скидки.</p>
        </div>
        <a href="{{ route('booking.index') }}" class="chip hover:bg-stone-50">Записаться →</a>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[380px_1fr]">
        <div class="space-y-6">
            <div class="card overflow-hidden">
                <div class="relative bg-gradient-to-br from-teal-800 via-teal-700 to-emerald-800 p-6 text-white">
                    <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="relative flex items-start justify-between">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-100/80">Баланс кошелька</div>
                            <div class="mt-2 text-4xl font-extrabold tracking-tight">{{ number_format($balance, 2, '.', ' ') }} ₽</div>
                        </div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20"><x-icon name="wallet" class="h-5 w-5" /></span>
                    </div>
                    <div class="relative mt-6 flex items-center justify-between text-xs text-teal-100/80">
                        <span>{{ Auth::user()->full_name }}</span>
                        <span>ID {{ Auth::id() }}</span>
                    </div>
                </div>
                <div class="p-4">
                    <button type="button" wire:click="openTopup" class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800">
                        <x-icon name="credit-card" class="h-4 w-4" /> Пополнить баланс
                    </button>
                </div>
            </div>

            <div class="card card-pad">
                <div class="flex items-center justify-between">
                    <h2 class="section-title">Промокоды</h2>
                    <span class="badge bg-amber-100 text-amber-800">{{ $promoCodes->count() }}</span>
                </div>
                <div class="mt-3 space-y-2">
                    @forelse($promoCodes as $promo)
                        <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/60 p-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-sm font-bold text-stone-900">{{ $promo->title }}</div>
                                    <div class="mt-1 font-mono text-xs font-bold tracking-wider text-amber-800">{{ $promo->code }}</div>
                                </div>
                                <span class="badge bg-white text-amber-800 ring-1 ring-amber-200">{{ $promo->type_label }}</span>
                            </div>
                            <div class="mt-2 text-[11px] text-stone-500">
                                @if($promo->service_category) Только для категории «{{ \App\Models\Service::CATEGORIES[$promo->service_category] ?? $promo->service_category }}». @endif
                                @if($promo->expires_at) Действует до {{ $promo->expires_at->format('d.m.Y') }}. @endif
                                Применится автоматически при записи.
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-stone-400">Пока нет доступных промокодов. Они появятся здесь после начислений.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="section-title">История операций</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="table-modern">
                    <thead>
                        <tr><th>Дата</th><th>Операция</th><th class="text-right">Сумма</th></tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $transaction)
                            @php
                                $type = $transaction->meta['type'] ?? ($transaction->type === 'deposit' ? 'topup' : 'payment');
                                $typeLabel = match ($type) {
                                    'card_topup' => 'Пополнение картой',
                                    'topup' => 'Пополнение кошелька',
                                    'payment' => 'Оплата заказа',
                                    'admin_adjustment' => 'Корректировка баланса',
                                    default => $type,
                                };
                            @endphp
                            <tr>
                                <td class="whitespace-nowrap text-stone-500">{{ $transaction->created_at->format('d.m.Y H:i') }}</td>
                                <td>
                                    <span class="font-medium text-stone-800">{{ $typeLabel }}</span>
                                    @if(! empty($transaction->meta['card_last4']))
                                        <span class="text-xs text-stone-400">· карта •••• {{ $transaction->meta['card_last4'] }}</span>
                                    @endif
                                </td>
                                <td class="text-right font-bold {{ $transaction->type === 'deposit' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $transaction->type === 'deposit' ? '+' : '−' }}{{ number_format((float) $transaction->amountFloat, 2, '.', ' ') }} ₽
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 text-center text-stone-400">Операций пока нет</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Модальное окно пополнения --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-stone-900/50 backdrop-blur-sm" wire:click="closeTopup"></div>
            <div class="relative w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                @if($step === 'form')
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-teal-700"><x-icon name="credit-card" class="h-5 w-5" /></span>
                                <div>
                                    <h3 class="text-lg font-extrabold text-stone-900">Пополнение кошелька</h3>
                                    <p class="text-xs text-stone-500">Введите сумму и данные карты</p>
                                </div>
                            </div>
                            <button type="button" wire:click="closeTopup" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100">✕</button>
                        </div>

                        <div class="mt-5">
                            <label class="label">Сумма пополнения, ₽</label>
                            <input type="number" min="1" step="1" wire:model.live="amount" class="field text-lg font-bold" placeholder="1000">
                            @error('amount')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach($presets as $preset)
                                    <button type="button" wire:click="selectPreset({{ $preset }})" class="chip transition {{ (float) $amount === (float) $preset ? 'border-teal-500 bg-teal-50 text-teal-700' : 'hover:border-teal-300 hover:text-teal-700' }}">{{ number_format($preset, 0, '.', ' ') }} ₽</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="label">Номер карты</label>
                            <input type="text" inputmode="numeric" maxlength="19" value="{{ $cardNumber }}" class="field font-mono tracking-wider" placeholder="0000 0000 0000 0000"
                                   x-data
                                   x-on:input="
                                       let digits = $event.target.value.replace(/\D/g, '').slice(0, 16);
                                       let formatted = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
                                       $event.target.value = formatted;
                                       $wire.set('cardNumber', formatted, false);
                                   ">
                            @error('cardNumber')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div>
                                <label class="label">Срок действия</label>
                                <input type="text" inputmode="numeric" maxlength="5" value="{{ $cardExpiry }}" class="field font-mono" placeholder="ММ/ГГ"
                                       x-data
                                       x-on:input="
                                           let digits = $event.target.value.replace(/\D/g, '').slice(0, 4);
                                           let formatted = digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits;
                                           $event.target.value = formatted;
                                           $wire.set('cardExpiry', formatted, false);
                                       ">
                                @error('cardExpiry')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="label">CVV</label>
                                <input type="password" inputmode="numeric" maxlength="3" value="{{ $cardCvc }}" class="field font-mono" placeholder="•••"
                                       x-data
                                       x-on:input="
                                           let digits = $event.target.value.replace(/\D/g, '').slice(0, 3);
                                           $event.target.value = digits;
                                           $wire.set('cardCvc', digits, false);
                                       ">
                                @error('cardCvc')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <button type="button" wire:click="proceedToConfirm" class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-semibold text-white hover:bg-teal-800">
                            Продолжить <x-icon name="chevron-right" class="h-4 w-4" />
                        </button>
                    </div>
                @elseif($step === 'confirm')
                    <div class="p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-teal-700"><x-icon name="credit-card" class="h-5 w-5" /></span>
                            <div>
                                <h3 class="text-lg font-extrabold text-stone-900">Подтвердите пополнение</h3>
                                <p class="text-xs text-stone-500">Проверьте сумму и данные карты</p>
                            </div>
                        </div>
                        <div class="mt-5 rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-100">
                            <div class="flex justify-between text-sm"><span class="text-stone-500">Сумма</span><span class="text-lg font-extrabold text-teal-800">{{ number_format((float) $amount, 2, '.', ' ') }} ₽</span></div>
                            <div class="mt-2 flex justify-between text-sm"><span class="text-stone-500">Карта</span><span class="font-semibold text-stone-800">•••• {{ substr(preg_replace('/\D/', '', $cardNumber), -4) }}</span></div>
                            <div class="mt-2 flex justify-between text-sm"><span class="text-stone-500">Срок</span><span class="font-semibold text-stone-800">{{ $cardExpiry }}</span></div>
                        </div>
                        <div class="mt-5 flex gap-3">
                            <button type="button" wire:click="backToForm" class="flex-1 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50">Изменить</button>
                            <button type="button" wire:click="confirmTopUp" class="flex-1 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Подтвердить</button>
                        </div>
                    </div>
                @elseif($step === 'processing')
                    <div class="p-10 text-center" x-data x-init="setTimeout(() => $wire.finishTopUp(), 1700)">
                        <div class="mx-auto h-14 w-14 animate-spin rounded-full border-4 border-teal-100 border-t-teal-700"></div>
                        <h3 class="mt-5 text-lg font-extrabold text-stone-900">Пополняем кошелёк…</h3>
                        <p class="mt-1 text-sm text-stone-500">Связываемся с банком. Не закрывайте окно.</p>
                    </div>
                @elseif($step === 'success')
                    <div class="p-8 text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check" class="h-9 w-9" /></div>
                        <h3 class="mt-4 text-xl font-extrabold text-stone-900">Баланс пополнен</h3>
                        <p class="mt-1 text-sm text-stone-500">Зачислено {{ number_format($successAmount, 2, '.', ' ') }} ₽. Можно оплачивать заказы.</p>
                        <button type="button" wire:click="closeTopup" class="mt-6 w-full rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Готово</button>
                    </div>
                @elseif($step === 'failed')
                    <div class="p-8 text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-100 text-rose-600"><x-icon name="info" class="h-9 w-9" /></div>
                        <h3 class="mt-4 text-xl font-extrabold text-stone-900">Платёж не прошёл</h3>
                        <p class="mt-1 text-sm text-stone-500">{{ $failureMessage }}</p>
                        <div class="mt-6 flex gap-3">
                            <button type="button" wire:click="closeTopup" class="flex-1 rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700">Закрыть</button>
                            <button type="button" wire:click="openTopup" class="flex-1 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white">Попробовать снова</button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

