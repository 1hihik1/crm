@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }
    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Навигация по страницам" class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs font-medium text-stone-500">
                Показано
                @if ($paginator->firstItem())
                    <span class="font-bold text-stone-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-bold text-stone-700">{{ $paginator->count() }}</span>
                @endif
                из <span class="font-bold text-stone-700">{{ $paginator->total() }}</span>
            </p>

            <div class="flex flex-wrap items-center gap-1">
                {{-- Назад --}}
                @if ($paginator->onFirstPage())
                    <span class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs font-semibold text-stone-300">← Назад</span>
                @else
                    <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50 disabled:opacity-50">← Назад</button>
                @endif

                {{-- Страницы --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-xs font-bold text-stone-400">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-bold text-white">{{ $page }}</span>
                            @else
                                <button type="button" wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">{{ $page }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Вперёд --}}
                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50 disabled:opacity-50">Вперёд →</button>
                @else
                    <span class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs font-semibold text-stone-300">Вперёд →</span>
                @endif
            </div>
        </nav>
    @endif
</div>
