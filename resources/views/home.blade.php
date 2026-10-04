@extends('layouts.dashboard')

@section('title', 'Início')

@section('content')
    @php
        $utilizador = auth()->user();
        // Mosaicos do "Para onde vamos?": cada um leva a uma parte do site e tem a
        // animação do cabeçalho dessa página (catálogo = arcada, estúdios = globo...)
        $globo = [
            'background' => 'transparent', 'baseColor' => '#FF8BE6', 'phrase' => 'gamecatestudiosdetodoomundo',
            'density' => 80, 'glyphSize' => 80, 'speed' => 60, 'hover' => 0,
            'globe' => ['radius' => 110], 'pointer' => ['light' => 140, 'zoom' => 100, 'pins' => 0],
        ];
        $saturno = [
            'coreColor' => '#4D8DFF', 'ringColor' => '#FF3EC9', 'density' => 10, 'particleSize' => 14,
            'glow' => 18, 'tilt' => 28, 'roll' => -30, 'spinSpeed' => 5, 'sizePercent' => 90,
        ];
        $mosaicos = [
            ['rota' => route('jogos.index'), 'titulo' => 'Catálogo de jogos', 'texto' => 'Pesquisa, filtra e compara '.$totalJogos.' jogos.',
                'animacao' => 'arcade', 'icone' => 'gamepad-2', 'classes' => 'sm:col-span-2 lg:row-span-2', 'grande' => true],
            ['rota' => route('plataformas.index'), 'titulo' => 'Plataformas', 'texto' => 'Mobile, PC e consolas.',
                'animacao' => 'orbitas', 'icone' => 'layers', 'classes' => 'sm:col-span-2'],
            ['rota' => route('estudios.index'), 'titulo' => 'Estúdios', 'texto' => $totalEstudios.' criadores para seguir.',
                'animacao' => 'globo', 'props' => $globo, 'icone' => 'building', 'classes' => ''],
            // As editoras têm as capas a deslizar (como no cabeçalho delas)
            ['rota' => route('editoras.index'), 'titulo' => 'Editoras', 'texto' => 'Quem publica os jogos.',
                'capas' => true, 'icone' => 'briefcase', 'classes' => ''],
            ['rota' => route('descanso'), 'titulo' => 'Zona de descanso', 'texto' => 'Mini jogos, rankings e um gato a dormir.',
                'animacao' => 'sono', 'icone' => 'coffee', 'classes' => 'sm:col-span-2'],
            $utilizador
                ? ['rota' => route('estatisticas'), 'titulo' => 'Estatísticas', 'texto' => 'O catálogo em números.',
                    'animacao' => 'grafico', 'icone' => 'chart-column', 'classes' => '']
                : ['rota' => route('register'), 'titulo' => 'Criar conta', 'texto' => 'Reviews, favoritos e rankings.',
                    'animacao' => 'hiperespaco', 'icone' => 'user-plus', 'classes' => ''],
            $utilizador
                ? ['rota' => route('dashboard'), 'titulo' => 'O meu painel', 'texto' => 'Favoritos, reviews e conquistas.',
                    'animacao' => 'constelacao', 'icone' => 'layout-dashboard', 'classes' => '']
                : ['rota' => route('login'), 'titulo' => 'Entrar', 'texto' => 'Já tens conta? Bem-vindo de volta.',
                    'animacao' => 'saturno', 'props' => $saturno, 'icone' => 'log-in', 'classes' => ''],
        ];
    @endphp

    {{-- Ritmo: o herói e o "para onde vamos" juntos; as secções abaixo com mais ar --}}
    <div class="space-y-14">
        {{-- Herói: o gato do GameCat corre numa pista de 8 bits e apanha moedas
             (resources/js/cenas/desfile.js). É a página mais animada do site --}}
        <header class="heroi relative isolate overflow-hidden rounded-3xl border border-border bg-card-solid">
            @include('partials.animacao', [
                'nome' => 'desfile',
                'classes' => 'absolute inset-0 [mask-image:linear-gradient(to_left,black_55%,rgb(0_0_0/0.2)_90%)]',
            ])
            <div class="relative z-10 flex min-h-[30rem] flex-col justify-between gap-10 p-6 pb-24 md:min-h-[34rem] md:p-12">
                <div class="max-w-2xl">
                    <p class="heroi__selo"><span aria-hidden="true"></span> Mobile · PC · Consolas</p>
                    <h1 class="mt-5 font-display text-5xl leading-[0.95] font-bold tracking-tight text-balance text-foreground md:text-7xl">
                        O teu catálogo de <span class="texto-destaque">jogos</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-pretty text-muted-foreground md:text-lg">
                        Descobre jogos, compara-os, lê o que a comunidade pensa e, quando precisares de uma pausa, joga um minuto na zona de descanso.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('jogos.index') }}" class="btn-primary">
                            <i data-lucide="gamepad-2" class="h-4 w-4"></i> Explorar o catálogo
                        </a>
                        <a href="{{ route('descanso') }}" class="btn-secondary">
                            <i data-lucide="coffee" class="h-4 w-4"></i> Zona de descanso
                        </a>
                        @guest
                            <a href="{{ route('register') }}" class="btn-ghost">Criar conta</a>
                        @endguest
                    </div>
                </div>

                <dl class="heroi__numeros">
                    @foreach ([
                        ['rotulo' => 'Jogos', 'valor' => $totalJogos],
                        ['rotulo' => 'Estúdios', 'valor' => $totalEstudios],
                        ['rotulo' => 'Editoras', 'valor' => $totalEditoras],
                        ['rotulo' => 'Reviews', 'valor' => $totalReviews],
                    ] as $numero)
                        <div>
                            <dt>{{ $numero['rotulo'] }}</dt>
                            <dd class="font-pixel tabular-nums" data-contar="{{ $numero['valor'] }}">{{ $numero['valor'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </header>

        {{-- Para onde vamos? Um mosaico com todas as partes do site --}}
        <section class="!mt-8 space-y-4" aria-labelledby="titulo-explorar">
            <div class="flex items-end justify-between gap-4">
                <h2 id="titulo-explorar" class="section-title">Para onde vamos?</h2>
                <button type="button" data-gaveta-abrir aria-controls="gaveta" aria-haspopup="dialog" aria-expanded="false"
                    class="text-sm font-semibold text-primary hover:text-primary/80">Ver o menu completo</button>
            </div>
            <div class="mosaico-inicio">
                @foreach ($mosaicos as $mosaico)
                    <a href="{{ $mosaico['rota'] }}" @class(['mosaico-inicio__item group', $mosaico['classes'], 'is-grande' => $mosaico['grande'] ?? false])>
                        @if ($mosaico['capas'] ?? false)
                            @include('partials.fundo-capas', ['classes' => 'absolute inset-0 -z-10 opacity-60'])
                        @else
                            @include('partials.animacao', ['nome' => $mosaico['animacao'], 'props' => $mosaico['props'] ?? [], 'classes' => 'absolute inset-0'])
                        @endif
                        <span class="mosaico-inicio__veu" aria-hidden="true"></span>
                        <span class="relative z-10 mt-auto flex items-end justify-between gap-3">
                            <span>
                                <span class="mosaico-inicio__icone"><i data-lucide="{{ $mosaico['icone'] }}" class="h-4 w-4"></i></span>
                                <span class="mt-3 block font-display text-xl font-bold text-foreground {{ ($mosaico['grande'] ?? false) ? 'md:text-3xl' : '' }}">{{ $mosaico['titulo'] }}</span>
                                <span class="mt-1 block text-sm text-muted-foreground">{{ $mosaico['texto'] }}</span>
                            </span>
                            <i data-lucide="arrow-right" class="h-5 w-5 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-1 group-hover:text-primary"></i>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Montra: os jogos em destaque, com as imagens a ocupar o palco.
             Troca a cada 6 s (pausa com o rato), ver resources/js/movimento.js --}}
        @if ($emDestaque->isNotEmpty())
            @php $montra = $emDestaque->take(5); @endphp
            <section data-montra data-tempo="6000" tabindex="-1" aria-roledescription="carrossel" aria-label="Jogos em destaque"
                class="montra relative isolate min-h-[26rem] overflow-hidden rounded-2xl border border-border bg-card-solid md:min-h-[32rem]">
                @foreach ($montra as $jogo)
                    <article @class(['montra__slide absolute inset-0', 'is-ativa' => $loop->first]) data-jogo-id="{{ $jogo->id }}"
                        aria-roledescription="slide" aria-label="{{ $loop->iteration }} de {{ $montra->count() }}: {{ $jogo->nome }}">
                        <img src="{{ asset('storage/' . $jogo->capa) }}" alt="" decoding="async"
                            @if (! $loop->first) loading="lazy" @endif
                            class="montra__imagem absolute inset-0 h-full w-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-r from-background via-background/70 to-transparent md:via-background/40"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-background via-transparent to-background/30"></div>

                        <div class="montra__texto relative z-10 flex h-full max-w-2xl flex-col justify-end gap-3 p-6 pb-28 md:p-10 md:pb-32">
                            <h2 class="font-display text-3xl leading-[1.05] font-bold tracking-tight text-balance text-white md:text-5xl">{{ $jogo->nome }}</h2>
                            <p class="text-sm text-white/75 md:text-base">
                                {{ $jogo->estudio_nome }}
                                @if ($jogo->genero) · {{ $jogo->genero }} @endif
                                · {{ \Carbon\Carbon::parse($jogo->data_lancamento)->year }}
                            </p>
                            <div class="mt-2 flex flex-wrap gap-3">
                                <a href="{{ route('jogos.show', $jogo->id) }}" class="btn-primary">
                                    Ver jogo <i data-lucide="arrow-right" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('jogos.index') }}" class="btn-secondary bg-black/30 backdrop-blur-md">Todo o catálogo</a>
                            </div>
                        </div>
                    </article>
                @endforeach

                {{-- Miniaturas: escolher o slide; a ativa mostra o tempo que falta --}}
                <div class="absolute right-4 bottom-4 left-4 z-20 flex gap-2 md:right-8 md:bottom-6 md:left-auto">
                    {{-- Parar/retomar a troca automática (WCAG 2.2.2: conteúdo que se mexe sozinho tem de poder ser parado) --}}
                    {{-- Pausa/retoma a troca automática dos destaques (não é um vídeo) --}}
                    <button type="button" data-montra-pausa aria-pressed="false" aria-label="Parar a troca automática dos destaques"
                        title="Parar a troca automática dos destaques"
                        class="flex shrink-0 flex-col items-center justify-center gap-1 self-stretch rounded-lg border border-white/15 bg-black/40 px-3 text-[10px] font-semibold text-white/80 backdrop-blur-md hover:text-white">
                        <i data-lucide="pause" class="h-4 w-4" data-icone-pausa></i>
                        <i data-lucide="play" class="h-4 w-4" data-icone-continuar hidden></i>
                        <span data-montra-rotulo>Parar</span>
                    </button>
                    @foreach ($montra as $jogo)
                        <button type="button" class="montra__miniatura group/mini relative flex-1 overflow-hidden rounded-lg border border-white/15 text-left md:w-28 md:flex-none"
                            aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="Mostrar {{ $jogo->nome }}">
                            <img src="{{ \App\Support\Imagens::urlMiniatura($jogo->capa) }}" alt="" loading="lazy" decoding="async"
                                class="aspect-video w-full object-cover opacity-50 transition-opacity group-hover/mini:opacity-90 group-aria-[current=true]/mini:opacity-100">
                            <span class="absolute inset-x-0 bottom-0 h-0.5 bg-white/20">
                                <span class="montra__progresso block h-full bg-primary"></span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- Atalhos para as secções: Mobile, PC e Consolas --}}
            @if ($familias->isNotEmpty())
                <section class="space-y-4" aria-labelledby="titulo-plataformas">
                    <div class="flex items-end justify-between gap-4">
                        <h2 id="titulo-plataformas" class="section-title">Explorar por plataforma</h2>
                        <a href="{{ route('plataformas.index') }}" class="text-sm font-semibold text-primary hover:text-primary/80">Ver secções</a>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        @foreach ($familias->where('familia', '!=', 'outra') as $familia)
                            <a href="{{ route('plataformas.show', $familia->familia) }}"
                                class="cartao-jogo group relative flex flex-col gap-3 overflow-hidden rounded-2xl border border-border bg-card-solid p-4">
                                <i data-lucide="{{ $familia->icone }}" class="h-6 w-6 text-primary"></i>
                                <span>
                                    <span class="block font-display text-lg font-bold text-foreground">{{ $familia->nome }}</span>
                                    <span class="block text-xs text-muted-foreground">{{ $familia->total }} {{ $familia->total == 1 ? 'jogo' : 'jogos' }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Populares: fila de capas com setas --}}
            @include('partials.fila-jogos', [
                'id' => 'populares', 'titulo' => 'Populares no catálogo', 'icone' => 'flame',
                'jogos' => $emDestaque->slice(5)->values(), 'link' => route('jogos.index'),
            ])
        @endif

        {{-- Secções temáticas (InicioQuery): melhores do ano, Android, jogar com amigos,
             multiplayer, free to play, mais leves, premiados e favoritos do público --}}
        @foreach ($seccoes as $seccao)
            @include('partials.fila-jogos', $seccao)
        @endforeach

        {{-- Mais bem avaliados --}}
        @if ($topJogos->count())
            <section class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="section-title">
                        <i data-lucide="star" class="h-5 w-5 text-gold"></i> Mais bem avaliados
                    </h2>
                    <a href="{{ route('jogos.index') }}" class="text-sm font-semibold text-primary hover:text-primary/80">Ver todos</a>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($topJogos as $jogo)
                        @include('dashboard.partials.cartao-jogo', ['jogo' => $jogo, 'posicao' => $loop->iteration])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Estúdios em destaque --}}
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="section-title">Estúdios em destaque</h2>
                <a href="{{ route('estudios.index') }}" class="text-sm font-semibold text-primary hover:text-primary/80">Diretório completo</a>
            </div>

            @if ($destaques->count())
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($destaques->take(8) as $estudio)
                        <a href="{{ route('jogos.porEstudio', $estudio->id) }}"
                            class="cartao-jogo group flex flex-col overflow-hidden rounded-2xl border border-border bg-card-solid">
                            @include('partials.mosaico-capas', ['capas' => $estudio->capas, 'classes' => 'h-32'])
                            <span class="relative -mt-6 flex items-end gap-3 px-4 pb-4">
                                @include('partials.avatar', [
                                    'nome' => $estudio->nome,
                                    'id' => $estudio->id,
                                    'foto' => $estudio->logo,
                                    'forma' => 'quadrado',
                                    'classes' => 'h-11 w-11 shrink-0 rounded-xl text-base ring-4 ring-card-solid',
                                ])
                                <span class="min-w-0">
                                    <span class="block truncate font-bold text-foreground group-hover:text-primary">{{ $estudio->nome }}</span>
                                    <span class="block text-xs text-muted-foreground">
                                        {{ $estudio->jogos_count }} {{ $estudio->jogos_count == 1 ? 'jogo' : 'jogos' }}
                                    </span>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="empty-state">Ainda não há estúdios registados.</p>
            @endif
        </section>
    </div>
@endsection
