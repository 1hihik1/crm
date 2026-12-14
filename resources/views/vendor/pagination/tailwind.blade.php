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

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs font-semibold text-stone-300">← Назад</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">← Назад</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-xs font-bold text-stone-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">Вперёд →</a>
            @else
                <span class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs font-semibold text-stone-300">Вперёд →</span>
            @endif
        </div>
    </nav>
@endif
