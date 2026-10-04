{{--
    Cabeçalho do site: botão do menu (abre a gaveta), logótipo, links
    principais ao centro, pesquisa e conta. Fica só no topo da página: o que
    acompanha o scroll é a pílula (partials/pilula).
--}}
@php
    $utilizador = auth()->user();
    $catalogo = \App\Support\Navegacao::catalogo($utilizador);
    // Ao centro só as áreas do catálogo: o logótipo já leva ao início/dashboard
    $principais = array_values(array_filter($catalogo, fn ($link) => ! in_array($link['rota'], ['dashboard', 'home'], true)));
@endphp
<header data-cabecalho class="cabecalho">
    <div class="cabecalho__linha">
        {{-- Menu completo (gaveta) --}}
        <button type="button" data-gaveta-abrir aria-controls="gaveta" aria-expanded="false" aria-haspopup="dialog"
            class="botao-icone -ml-2">
            <i data-lucide="menu" class="h-5 w-5"></i>
            <span class="sr-only">Abrir menu</span>
        </button>

        <div class="cabecalho__marca shrink-0">
            @include('partials.brand', ['compacto' => true])
        </div>

        <nav aria-label="Principal" class="cabecalho__nav">
            @foreach ($principais as $link)
                <a href="{{ route($link['rota']) }}" @class(['cabecalho__link', 'is-active' => $link['ativo']])
                    @if ($link['ativo']) aria-current="page" @endif>{{ $link['nome'] }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2 lg:gap-3">
            <button type="button" data-pesquisa-abrir aria-haspopup="dialog" aria-controls="pesquisa-rapida" aria-label="Pesquisar jogos e estúdios"
                class="cabecalho__pesquisa xl:w-56">
                <i data-lucide="search" class="h-4 w-4 shrink-0"></i>
                <span class="cabecalho__pesquisa-texto">
                    <span class="flex-1 text-left">Pesquisar…</span>
                    <kbd class="tecla">Ctrl K</kbd>
                </span>
            </button>

            <div class="hidden sm:block">
                @include('partials.conta', ['compacta' => true])
            </div>
        </div>
    </div>
</header>
