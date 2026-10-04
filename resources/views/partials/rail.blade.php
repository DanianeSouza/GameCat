{{--
    Barra de ícones (navegação "rail", só no computador): estreita e sempre à
    vista; ao passar o rato ou com o foco do teclado abre e mostra os nomes.
    O botão de cima abre a gaveta completa (pesquisa, "nesta página"...).
    $totalDenunciasPendentes vem do View Composer em AppServiceProvider.
--}}
@php
    $utilizador = auth()->user();
    $catalogo = \App\Support\Navegacao::catalogo($utilizador);
    $administracao = \App\Support\Navegacao::administracao($utilizador, $totalDenunciasPendentes ?? 0);
@endphp
<aside class="rail" aria-label="Navegação">
    <div class="rail__painel">
        <div class="rail__topo">
            @include('partials.brand', ['compacto' => true, 'soEmblema' => true])
        </div>

        <button type="button" data-gaveta-abrir aria-controls="gaveta" aria-expanded="false" aria-haspopup="dialog" class="rail__item">
            <i data-lucide="menu"></i>
            <span class="rail__rotulo">Menu completo</span>
        </button>
        <button type="button" data-pesquisa-abrir aria-haspopup="dialog" aria-controls="pesquisa-rapida" class="rail__item">
            <i data-lucide="search"></i>
            <span class="rail__rotulo">Pesquisar <kbd class="tecla ml-auto">Ctrl K</kbd></span>
        </button>

        <span class="rail__divisor" aria-hidden="true"></span>

        <nav aria-label="Catálogo" class="flex flex-col gap-1">
            @foreach ($catalogo as $link)
                <a href="{{ route($link['rota']) }}" @class(['rail__item', 'is-active' => $link['ativo']])
                    @if ($link['ativo']) aria-current="page" @endif>
                    <i data-lucide="{{ $link['icone'] }}"></i>
                    <span class="rail__rotulo">{{ $link['nome'] }}</span>
                </a>
            @endforeach
        </nav>

        @if (count($administracao))
            <span class="rail__divisor" aria-hidden="true"></span>
            <nav aria-label="Administração" class="flex flex-col gap-1">
                @foreach ($administracao as $link)
                    <a href="{{ route($link['rota']) }}" @class(['rail__item rail__item--admin', 'is-active' => $link['ativo']])
                        @if ($link['ativo']) aria-current="page" @endif>
                        <i data-lucide="{{ $link['icone'] }}"></i>
                        <span class="rail__rotulo">{{ $link['nome'] }}</span>
                        @if (! empty($link['badge']))
                            <span class="rail__badge" aria-label="{{ $link['badge'] }} pendentes">{{ $link['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @endif

        <p class="rail__credito">
            <span class="rail__rotulo">Dados e imagens: <a href="https://rawg.io" target="_blank" rel="noopener" class="font-semibold hover:text-foreground">RAWG</a></span>
        </p>
    </div>
</aside>
