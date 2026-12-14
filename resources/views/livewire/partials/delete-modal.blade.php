@if($showDeleteModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" aria-modal="true" role="dialog">
        <div class="absolute inset-0 bg-stone-900/50 backdrop-blur-sm" wire:click="cancelDelete"></div>

        <div class="relative w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
            <div class="relative bg-gradient-to-br from-rose-700 to-rose-900 p-6 text-white">
                <div class="absolute -right-8 -top-8 h-28 w-28 rounded-full bg-white/10 blur-2xl"></div>
                <div class="relative flex items-start gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/20">
                        <x-icon name="trash" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-lg font-extrabold">Удалить запись?</h3>
                        <p class="text-xs text-rose-100/80">Это действие нельзя отменить.</p>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <p class="text-sm leading-relaxed text-stone-600">
                    Вы собираетесь удалить <strong class="text-stone-900">{{ $deleteTargetLabel }}</strong>.
                    Связанные данные могут стать недоступны.
                </p>

                <div class="mt-5 flex gap-3">
                    <button type="button" wire:click="cancelDelete" class="flex-1 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50">Отмена</button>
                    <button type="button" wire:click="performDelete" class="flex-1 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">Удалить</button>
                </div>
            </div>
        </div>
    </div>
@endif
