{{--
    Lista contínua (usar com ->links('pagination::continuo') e marcar a grelha
    com data-lista-continua). Em vez de saltar entre as páginas 1 2 3...,
    "Mostrar mais" acrescenta a página seguinte por baixo (lista-continua.js).
    As duas primeiras cargas acontecem sozinhas ao chegar ao fim da lista;
    depois é preciso carregar no botão, para o rodapé continuar alcançável.
    Sem JavaScript (ou ao abrir um link com ?page=N) ficam os números.
--}}
@if ($paginator->hasPages())
    @php
        $restantes = max(0, $paginator->total() - $paginator->lastItem());
        $percentagem = $paginator->total() > 0 ? round($paginator->lastItem() / $paginator->total() * 100) : 100;
        $naPrimeira = $paginator->onFirstPage();
    @endphp
    <div class="lista-continua" data-lista-continua-controlo
        data-ate="{{ $paginator->lastItem() }}" data-por-pagina="{{ $paginator->perPage() }}" data-total="{{ $paginator->total() }}"
        data-proxima="{{ $paginator->nextPageUrl() }}">
        <div class="lista-continua__estado">
            <p data-lista-continua-estado aria-live="polite">
                @if ($naPrimeira)
                    A mostrar <strong class="font-pixel text-foreground">{{ $paginator->lastItem() }}</strong>
                @else
                    A mostrar <strong class="font-pixel text-foreground">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong>
                @endif
                de <strong class="font-pixel text-foreground">{{ $paginator->total() }}</strong>
            </p>
            <span class="lista-continua__barra" aria-hidden="true"><span data-lista-continua-barra style="width: {{ $percentagem }}%"></span></span>
        </div>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary lista-continua__mais" data-lista-continua-mais>
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span data-lista-continua-rotulo>Mostrar mais {{ min($paginator->perPage(), $restantes) }}</span>
            </a>
        @else
            <p class="text-sm text-muted-foreground">Chegaste ao fim da lista.</p>
        @endif

        {{-- Números: com JavaScript escondem-se na primeira página (a lista cresce
             no mesmo sítio); ao abrir diretamente uma página N ficam à vista --}}
        <div @if ($naPrimeira) data-lista-continua-paginas @endif class="w-full">
            @include('pagination::catalogo')
        </div>
    </div>
@endif
