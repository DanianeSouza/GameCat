{{--
    Gaveta de navegação (navegações "gaveta" e "rail"): um <dialog> que entra
    pela esquerda. Tem, por esta ordem:
      1. pesquisa (nos jogos, estúdios ou editoras; por omissão na lista da
         página atual) e as últimas pesquisas de quem tem sessão;
      2. "Nesta página": atalhos para as secções da página atual (montados
         em navegacao.js a partir dos títulos) e, se a página os definir,
         atalhos próprios (@section('nesta-pagina'), ex.: géneros no catálogo);
      3. o menu completo (partials/nav);
      4. "Vistos recentemente" (guardado no browser ao abrir uma ficha);
      5. conta e links legais.
    No computador pode ficar "fixa" (vira barra lateral; só na variante gaveta).
    $pesquisasGaveta vem do View Composer em AppServiceProvider.
--}}
@php
    $variante = $variante ?? 'gaveta';
    $utilizador = auth()->user();
    $alvo = \App\Support\Navegacao::alvoPesquisa();
    $alvos = ['jogos' => ['jogos.index', 'Jogos'], 'estudios' => ['estudios.index', 'Estúdios'], 'editoras' => ['editoras.index', 'Editoras']];
@endphp
<dialog id="gaveta" data-gaveta class="gaveta" aria-labelledby="gaveta-titulo">
    <div class="gaveta__topo">
        @include('partials.brand', ['compacto' => true])
        <h2 id="gaveta-titulo" class="sr-only">Menu</h2>
        <div class="ml-auto flex items-center gap-1">
            @if ($variante === 'gaveta')
                <button type="button" data-gaveta-fixar aria-pressed="false" class="botao-icone hidden lg:inline-flex" title="Fixar como barra lateral">
                    <i data-lucide="pin" class="h-4 w-4"></i>
                    <span class="sr-only">Fixar menu ao lado</span>
                </button>
            @endif
            <button type="button" data-gaveta-fechar class="botao-icone" aria-label="Fechar menu">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
    </div>

    <div class="gaveta__corpo">
        {{-- 1. Pesquisa --}}
        <form role="search" action="{{ route($alvo['rota']) }}" method="get" data-gaveta-pesquisa class="space-y-3">
            <div class="field-search">
                <i data-lucide="search"></i>
                <label for="gaveta-pesquisa" class="sr-only">Pesquisar</label>
                <input id="gaveta-pesquisa" type="search" name="search" minlength="3" required autocomplete="off"
                    placeholder="Pesquisar {{ mb_strtolower($alvos[$alvo['nome']][1]) }}…" class="field-input">
            </div>
            <div class="gaveta__alvos" role="group" aria-label="Pesquisar em">
                @foreach ($alvos as $chave => [$rota, $rotulo])
                    <button type="button" data-alvo="{{ route($rota) }}" data-alvo-nome="{{ mb_strtolower($rotulo) }}"
                        aria-pressed="{{ $alvo['nome'] === $chave ? 'true' : 'false' }}" class="gaveta__alvo">{{ $rotulo }}</button>
                @endforeach
            </div>
        </form>

        @if (! empty($pesquisasGaveta))
            <div>
                <h3 class="gaveta__seccao">Pesquisas recentes</h3>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($pesquisasGaveta as $termo)
                        <li><a href="{{ route('jogos.index', ['search' => $termo]) }}" class="chip hover:border-primary/50 hover:text-foreground">
                            <i data-lucide="history" class="h-3 w-3"></i> {{ $termo }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 2. Nesta página (escondido se a página não tiver secções) --}}
        <section data-nesta-pagina aria-labelledby="gaveta-nesta-pagina" @unless ($__env->hasSection('nesta-pagina')) hidden @endunless>
            <h3 id="gaveta-nesta-pagina" class="gaveta__seccao">Nesta página</h3>
            @yield('nesta-pagina')
            <ul data-nesta-pagina-lista class="gaveta__lista"></ul>
        </section>

        {{-- 3. Menu completo --}}
        <div>
            @include('partials.nav')
        </div>

        {{-- 4. Vistos recentemente (preenchido em navegacao.js) --}}
        <section data-vistos aria-labelledby="gaveta-vistos" hidden>
            <h3 id="gaveta-vistos" class="gaveta__seccao">Vistos recentemente</h3>
            <ul data-vistos-lista class="gaveta__vistos"></ul>
        </section>
    </div>

    {{-- 5. Conta e links legais --}}
    <div class="gaveta__fundo">
        @auth
            <div class="flex items-center gap-3">
                @include('partials.avatar', ['nome' => $utilizador->name, 'id' => $utilizador->id, 'foto' => $utilizador->avatar ?? null, 'classes' => 'h-9 w-9 text-sm'])
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold text-foreground">{{ $utilizador->name }}</p>
                    <p class="text-xs text-muted-foreground">{{ $utilizador->rotuloPapel() }}</p>
                </div>
                <a href="{{ route('profile.edit') }}" class="botao-icone" aria-label="Definições da conta"><i data-lucide="settings" class="h-4 w-4"></i></a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="botao-icone text-danger hover:bg-danger/10 hover:text-danger" aria-label="Terminar sessão">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                    </button>
                </form>
            </div>
        @else
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('login') }}" class="btn-secondary py-2">Entrar</a>
                <a href="{{ route('register') }}" class="btn-primary py-2">Criar conta</a>
            </div>
        @endauth
        <p class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground">
            <a href="{{ route('termos') }}" class="hover:text-foreground">Termos</a>
            <a href="{{ route('privacidade') }}" class="hover:text-foreground">Privacidade</a>
            <span>Dados e imagens: <a href="https://rawg.io" target="_blank" rel="noopener" class="font-semibold hover:text-foreground">RAWG</a></span>
        </p>
    </div>
</dialog>
