{{-- Paginação no estilo do design (usar com ->links('pagination::catalogo')) --}}
@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Paginação">
        @if ($paginator->onFirstPage())
            <span class="pager-item is-disabled" aria-disabled="true" aria-label="Página anterior">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
            </span>
        @else
            <a class="pager-item" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior">
                <i data-lucide="chevron-left" class="h-4 w-4"></i>
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pager-item is-disabled" aria-disabled="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pager-item is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pager-item" href="{{ $url }}" aria-label="Ir para a página {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="pager-item" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Página seguinte">
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </a>
        @else
            <span class="pager-item is-disabled" aria-disabled="true" aria-label="Página seguinte">
                <i data-lucide="chevron-right" class="h-4 w-4"></i>
            </span>
        @endif
    </nav>
@endif
