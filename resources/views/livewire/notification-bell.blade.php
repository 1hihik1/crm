<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public function with(): array
    {
        $user = Auth::user();

        if (! $user) {
            return ['unread' => 0, 'items' => collect()];
        }

        return [
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->limit(6)->get(),
        ];
    }

    public function openNotification(string $id): mixed
    {
        $user = Auth::user();
        $notification = $user->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('dashboard'));
    }

    public function markAllRead(): void
    {
        Auth::user()?->unreadNotifications->markAsRead();
    }
}; ?>

<div wire:poll.30s x-data="{ open: false }" @click.outside="open = false" class="relative">
    <button type="button" @click="open = ! open"
            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-stone-600 transition hover:bg-stone-100">
        <span class="relative">
            <x-icon name="bell" class="h-5 w-5" />
            @if($unread > 0)
                <span class="absolute -right-1.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unread }}</span>
            @endif
        </span>
        <span>Уведомления</span>
        @if($unread > 0)
            <span class="ml-auto rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-600">{{ $unread }}</span>
        @endif
    </button>

    <div x-cloak x-show="open"
         x-transition
         class="absolute right-0 top-full z-50 mt-2 w-[320px] max-w-[85vw] overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-stone-100 px-4 py-3">
            <span class="text-sm font-bold text-stone-900">Уведомления</span>
            @if($unread > 0)
                <button type="button" wire:click="markAllRead" class="text-xs font-semibold text-teal-700 hover:underline">Прочитать все</button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto">
            @forelse($items as $item)
                <button type="button" wire:click="openNotification('{{ $item->id }}')"
                        class="flex w-full items-start gap-3 border-b border-stone-100 px-4 py-3 text-left transition hover:bg-stone-50 {{ $item->read_at ? 'opacity-60' : '' }}">
                    @php
                        $kind = $item->data['kind'] ?? 'recommendation';
                        $category = $item->data['category'] ?? 'check';
                        $iconName = match (true) {
                            $kind === 'booking' => 'calendar',
                            $category === 'tires' => 'tire',
                            $category === 'oil' => 'oil',
                            $category === 'brakes' => 'brake',
                            $category === 'engine' => 'engine',
                            default => 'check',
                        };
                    @endphp
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $item->read_at ? 'bg-stone-100 text-stone-500' : 'bg-teal-50 text-teal-700' }}">
                        <x-icon :name="$iconName" class="h-5 w-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-stone-900">{{ $item->data['title'] ?? 'Уведомление' }}</span>
                        <span class="mt-0.5 block truncate text-xs text-stone-500">{{ $item->data['body'] ?? '' }}</span>
                        <span class="mt-1 block text-[10px] font-medium text-stone-400">{{ $item->created_at->diffForHumans() }}</span>
                    </span>
                    @if(! $item->read_at)
                        <span class="mt-1.5 ml-auto h-2 w-2 shrink-0 rounded-full bg-teal-500"></span>
                    @endif
                </button>
            @empty
                <div class="px-4 py-8 text-center text-sm text-stone-400">Пока нет уведомлений</div>
            @endforelse
        </div>
    </div>
</div>
