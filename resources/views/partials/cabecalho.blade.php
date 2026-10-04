{{--
    Cabeçalho completo, usado pelas navegações "gaveta" e "rail"
    (config/interface.php). Fica só no topo da página: o que acompanha o
    scroll é a pílula (partials/pilula) ou a barra de ícones (partials/rail).

    $variante = 'gaveta': logótipo, links principais ao centro, pesquisa,
                conta e o botão que abre a gaveta.
    $variante = 'rail':   a barra de ícones já tem o logótipo e os links, por
                isso no computador o cabeçalho mostra "onde estou".
--}}
@php
    $variante = $variante ?? 'gaveta';
    $utilizador = auth()->user();
    $catalogo = \App\Support\Navegacao::catalogo($utilizador);
    // Ao centro só as áreas do catálogo: o logótipo já leva ao início/dashboard
    $principais = array_values(array_filter($catalogo, fn ($link) => ! in_array($link['rota'], ['dashboard', 'home'], true)));
    $seccaoAtual = collect($catalogo)->firstWhere('ativo', true)['nome'] ?? null;
    $pagina = trim($__env->yieldContent('title'));
@endphp
<header data-cabecalho @class(['cabecalho', 'cabecalho--rail' => $variante === 'rail'])>
    <div class="cabecalho__linha">
        {{-- Menu (gaveta). Na variante rail, no computador, o botão está na barra de ícones --}}
        <button type="button" data-gaveta-abrir aria-controls="gaveta" aria-expanded="false" aria-haspopup="dialog"
            @class(['botao-icone -ml-2', 'lg:hidden' => $variante === 'rail'])>
            <i data-lucide="menu" class="h-5 w-5"></i>
            <span class="sr-only">Abrir menu</span>
        </button>

        <div @class(['cabecalho__marca shrink-0', 'lg:hidden' => $variante === 'rail'])>
            @include('partials.brand', ['compacto' => true])
        </div>

        @if ($variante === 'gaveta')
            <nav aria-label="Principal" class="cabecalho__nav">
                @foreach ($principais as $link)
                    <a href="{{ route($link['rota']) }}" @class(['cabecalho__link', 'is-active' => $link['ativo']])
                        @if ($link['ativo']) aria-current="page" @endif>{{ $link['nome'] }}</a>
                @endforeach
            </nav>
        @else
            {{-- Onde estou: secção › página --}}
            <nav aria-label="Localização" class="hidden min-w-0 flex-1 lg:block">
                <ol class="flex items-center gap-2 text-sm">
                    <li class="font-display text-base font-semibold text-foreground">{{ $seccaoAtual ?? config('app.name') }}</li>
                    @if ($pagina !== '' && mb_strtolower($pagina) !== mb_strtolower((string) $seccaoAtual))
                        <li aria-hidden="true" class="text-muted-foreground/60"><i data-lucide="chevron-right" class="h-4 w-4"></i></li>
                        <li class="truncate text-muted-foreground" aria-current="page">{{ $pagina }}</li>
                    @endif
                </ol>
            </nav>
        @endif

        <div class="ml-auto flex items-center gap-2 lg:gap-3">
            <button type="button" data-pesquisa-abrir aria-haspopup="dialog" aria-controls="pesquisa-rapida" aria-label="Pesquisar jogos e estúdios"
                @class(['cabecalho__pesquisa', 'lg:w-56 xl:w-72' => $variante === 'rail', 'xl:w-56' => $variante === 'gaveta'])>
                <i data-lucide="search" class="h-4 w-4 shrink-0"></i>
                <span class="cabecalho__pesquisa-texto">
                    <span class="flex-1 text-left">Pesquisar…</span>
                    <kbd class="tecla">Ctrl K</kbd>
                </span>
            </button>

            <div class="hidden sm:block">
                @include('partials.conta', ['compacta' => $variante === 'gaveta'])
            </div>
        </div>
    </div>
</header>
