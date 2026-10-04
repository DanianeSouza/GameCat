@extends('layouts.dashboard')

@section('title', 'Jogos')

@section('content')
    @php
        $ehAdmin = auth()->user()?->can('gerir-catalogo') ?? false;
        $filtrosAtivos = request('genero') || request('familia') || request('plataforma') || request('pegi') || request('estudio_id') || request('editora') || request('loja');
        $algumFiltro = $filtrosAtivos || request('search');
    @endphp

    <div class="space-y-6">
        <div class="page-header">
            {{-- Mini jogo de naves em pixel art que se joga sozinho (resources/js/cenas/arcade.js) --}}
            @include('partials.animacao', [
                'nome' => 'arcade',
                'classes' => 'absolute top-0 right-0 bottom-24 hidden w-3/5 md:block [mask-image:linear-gradient(to_left,black_55%,transparent)]',
            ])

            <div class="relative z-10">
                <h1 class="page-title">Catálogo de <span class="texto-destaque">jogos</span></h1>
                <p class="page-subtitle">Pesquisa, filtra por plataforma e compara jogos de mobile, PC e consolas.</p>
            </div>

            <div class="relative z-10 flex w-full flex-wrap items-center gap-3 sm:w-auto sm:flex-nowrap">
                <div class="field-search w-full sm:w-64">
                    <i data-lucide="search"></i>
                    <label for="pesquisa-jogos" class="sr-only">Pesquisar jogo</label>
                    <input id="pesquisa-jogos" type="search" name="search" value="{{ request('search') }}" form="filtros-jogos"
                        placeholder="Pesquisar" class="field-input focus:border-cyan focus:ring-cyan/50"
                        minlength="2" autocomplete="off" data-sugestoes="jogos" title="Escreve pelo menos 2 letras">
                </div>
                <button type="button" data-toggle="#painel-filtros" aria-controls="painel-filtros"
                    @class(['btn-secondary h-10 px-4 py-0', 'border-cyan/40 text-cyan' => $filtrosAtivos])>
                    <i data-lucide="funnel" class="h-4 w-4"></i>
                    <span>Filtros</span>
                </button>
                @if ($ehAdmin)
                    <a href="{{ route('admin.jogos.export') }}" download class="btn-secondary h-10 px-4 py-0" title="Exportar CSV">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        <span class="hidden sm:inline">Exportar CSV</span>
                    </a>
                    <a href="{{ route('jogos.create') }}" class="btn-primary h-10 shrink-0 py-0">
                        <i data-lucide="plus" class="h-4 w-4"></i> Novo jogo
                    </a>
                @endif
            </div>
        </div>

        {{-- Filtros (escondidos até carregar em "Filtros", ou abertos se já há algum ativo) --}}
        <form id="filtros-jogos" action="{{ route('jogos.index') }}" method="get">
            <div id="painel-filtros" class="cartao rounded-2xl p-5" @unless ($filtrosAtivos) hidden @endunless>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="filtro-estudio" class="field-label">Estúdio</label>
                        <select id="filtro-estudio" name="estudio_id" class="field-input">
                            <option value="">Todos os estúdios</option>
                            @foreach ($estudiosFiltro as $estudioFiltro)
                                @continue(! is_object($estudioFiltro))
                                <option value="{{ $estudioFiltro->id }}" @selected(request('estudio_id') == $estudioFiltro->id)>
                                    {{ $estudioFiltro->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filtro-genero" class="field-label">Género</label>
                        <select id="filtro-genero" name="genero" class="field-input">
                            <option value="">Todos os géneros</option>
                            @foreach ($generos as $generoOpcao)
                                <option value="{{ $generoOpcao }}" @selected(request('genero') == $generoOpcao)>{{ $generoOpcao }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filtro-plataforma" class="field-label">Plataforma</label>
                        {{-- Uma família inteira (ex.: "Toda a PlayStation") ou uma plataforma concreta (PS5) --}}
                        <select id="filtro-plataforma" name="plataforma" class="field-input">
                            <option value="">Todas as plataformas</option>
                            @foreach ($plataformasFiltro->groupBy('familia') as $familiaOpcao => $opcoes)
                                <optgroup label="{{ \App\Support\Plataformas::nome($familiaOpcao) }}">
                                    @foreach ($opcoes as $plataformaOpcao)
                                        <option value="{{ $plataformaOpcao->slug }}" @selected(request('plataforma') == $plataformaOpcao->slug)>{{ $plataformaOpcao->nome }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @if (request('familia'))
                            <input type="hidden" name="familia" value="{{ request('familia') }}">
                        @endif
                    </div>
                    <div>
                        <label for="filtro-editora" class="field-label">Editora</label>
                        <select id="filtro-editora" name="editora" class="field-input">
                            <option value="">Todas as editoras</option>
                            @foreach ($editorasFiltro as $editoraOpcao)
                                <option value="{{ $editoraOpcao->id }}" @selected(request('editora') == $editoraOpcao->id)>{{ $editoraOpcao->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filtro-loja" class="field-label">Loja</label>
                        <select id="filtro-loja" name="loja" class="field-input">
                            <option value="">Todas as lojas</option>
                            @foreach ($lojasFiltro as $lojaOpcao)
                                <option value="{{ $lojaOpcao->slug }}" @selected(request('loja') == $lojaOpcao->slug)>{{ $lojaOpcao->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filtro-pegi" class="field-label">PEGI</label>
                        <select id="filtro-pegi" name="pegi" class="field-input">
                            <option value="">Todos os PEGI</option>
                            @foreach ($pegis as $pegiOpcao)
                                <option value="{{ $pegiOpcao }}" @selected(request('pegi') == $pegiOpcao)>PEGI {{ $pegiOpcao }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-5 flex flex-wrap justify-end gap-3">
                    @if ($algumFiltro)
                        <a href="{{ route('jogos.index') }}" class="btn-ghost">
                            <i data-lucide="x" class="h-4 w-4"></i> Limpar filtros
                        </a>
                    @endif
                    <button type="submit" class="btn-primary">Filtrar</button>
                </div>
            </div>
        </form>

        @auth
            {{-- Form "vazio" do comparador: os botões "Comparar" das capas e a barra
                 flutuante associam-se a ele pelo atributo "form". Só para membros. --}}
            <form id="comparador-form" action="{{ route('jogos.comparar') }}" method="get"></form>

            {{-- Pesquisas recentes do utilizador (guardadas ao pesquisar) --}}
            @if (! empty($pesquisasRecentes) && ! request('search'))
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="flex items-center gap-1.5 text-muted-foreground"><i data-lucide="history" class="h-4 w-4"></i> Pesquisas recentes</span>
                    @foreach ($pesquisasRecentes as $termo)
                        <a href="{{ route('jogos.index', ['search' => $termo]) }}" class="chip-pesquisa">{{ $termo }}</a>
                    @endforeach
                    <form action="{{ route('pesquisa.limpar') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-muted-foreground hover:text-foreground">Limpar histórico</button>
                    </form>
                </div>
            @endif
        @endauth

        {{-- Barra de resultados: quantos jogos e ordenação --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted-foreground" aria-live="polite">
                <strong class="font-display text-base text-foreground tabular-nums">{{ $jogos->total() }}</strong>
                {{ $jogos->total() == 1 ? 'jogo' : 'jogos' }}
            </p>
            <div class="flex items-center gap-2">
                <label for="ordem-jogos" class="text-sm text-muted-foreground">Ordenar por</label>
                <select id="ordem-jogos" name="ordem" form="filtros-jogos" data-submeter-ao-mudar
                    class="field-input h-9 w-auto py-0 pr-8 text-sm">
                    @foreach (\App\Queries\JogosQuery::ORDENS as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected(request('ordem', 'nome') === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Montra de capas. O botão "Comparar" (só com sessão) fica no canto de cada capa;
             o h2 escondido mantém a ordem dos títulos (h1 → h2 → h3 dos cartões) --}}
        <h2 class="sr-only">Jogos</h2>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4" data-lista-continua="jogos">
            @forelse ($jogos as $jogo)
                <div class="group/comparar relative">
                    @include('partials.cartao-capa', ['jogo' => $jogo, 'i' => $loop->index % 4, 'classes' => 'h-full', 'detalhado' => true, 'prioridade' => $loop->index < 4])
                    @auth
                        <label class="comparar-botao" title="Comparar {{ $jogo->nome }}">
                            <input type="checkbox" name="ids[]" value="{{ $jogo->id }}" form="comparador-form" data-comparar class="sr-only">
                            <i data-lucide="git-compare-arrows" class="comparar-botao__icone h-4 w-4"></i>
                            <i data-lucide="check" class="comparar-botao__certo h-4 w-4"></i>
                            <span class="comparar-botao__texto">Comparar</span>
                            <span class="sr-only">{{ $jogo->nome }}</span>
                        </label>
                    @endauth
                </div>
            @empty
                <p class="empty-state sm:col-span-2 lg:col-span-3 2xl:col-span-4">
                    <i data-lucide="search-x" class="h-6 w-6"></i>
                    {{ $algumFiltro ? 'Nenhum jogo corresponde aos filtros.' : 'Ainda não há jogos registados.' }}
                </p>
            @endforelse
        </div>

        <div>
            {{ $jogos->links('pagination::continuo') }}
        </div>
    </div>

    @auth
        {{-- Barra flutuante: aparece quando há jogos escolhidos para comparar (ver app.js).
             Fica fora do bloco com animação de entrada: um elemento "fixed" dentro de um
             elemento animado com transform ficaria preso a ele e não ao ecrã --}}
        <div data-barra-comparar role="region" aria-label="Jogos escolhidos para comparar"
            class="barra-comparar fixed bottom-5 left-1/2 z-40 flex items-center gap-4 rounded-2xl border border-border bg-card-solid/95 px-5 py-3 shadow-2xl backdrop-blur-xl">
            <span class="text-sm"><strong data-total-comparar class="tabular-nums">0</strong> de {{ \App\Queries\JogosQuery::MAX_COMPARAR }} jogos escolhidos</span>
            <button type="button" data-limpar-comparar class="text-sm font-semibold text-muted-foreground hover:text-foreground">Limpar</button>
            <button type="submit" form="comparador-form" class="btn-primary h-9 py-0">
                <i data-lucide="git-compare-arrows" class="h-4 w-4"></i> Comparar
            </button>
        </div>
    @endauth
@endsection

{{-- Atalhos na gaveta do menu ("Nesta página") --}}
@section('nesta-pagina')
    @php
        $filtrosNaGaveta = request()->only('genero', 'familia', 'plataforma', 'pegi', 'estudio_id', 'editora', 'loja', 'search');
    @endphp
    <p class="mb-2 px-1 text-xs text-muted-foreground">Filtrar por género</p>
    <ul class="mb-3 flex flex-wrap gap-1.5">
        @foreach (collect($generos)->take(12) as $generoAtalho)
            <li>
                <a href="{{ route('jogos.index', [...request()->except('page', 'genero'), 'genero' => $generoAtalho]) }}"
                    @class(['chip hover:border-primary/50 hover:text-foreground', 'border-primary/60 text-foreground' => request('genero') === $generoAtalho])
                    @if (request('genero') === $generoAtalho) aria-current="true" @endif>{{ $generoAtalho }}</a>
            </li>
        @endforeach
    </ul>
    @if (array_filter($filtrosNaGaveta))
        <a href="{{ route('jogos.index') }}" class="link-muted mb-1 px-1">
            <i data-lucide="x" class="h-3.5 w-3.5"></i> Limpar filtros e pesquisa
        </a>
    @endif
@endsection
