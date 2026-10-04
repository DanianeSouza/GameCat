@extends('layouts.dashboard')

@section('title', 'Início')

@section('content')
    <div class="animate-fade-in space-y-8">
        {{-- Cabeçalho: título da página e números do catálogo --}}
        <header class="page-header gap-6 md:min-h-[16rem]">
            {{-- Tornado de linhas e pontos (Originkit Tornado): o catálogo inteiro num redemoinho --}}
            @include('partials.animacao', [
                'nome' => 'tornado',
                'classes' => 'absolute inset-y-0 right-0 hidden w-3/5 opacity-60 md:block [mask-image:linear-gradient(to_left,black_45%,transparent)]',
                'props' => [
                    'background' => 'transparent',
                    'topRadius' => 260, 'waistRadius' => 40, 'waistPosition' => 50, 'bottomRadius' => 620,
                    'twist' => 2.4, 'zoom' => 72, 'speed' => 6,
                    'lineOptions' => ['count' => 70, 'color' => '#4d8dff', 'glow' => 7],
                    'dots' => true,
                    'dotOptions' => ['count' => 600, 'size' => 16, 'color' => '#ff3ec9', 'glow' => 7, 'flicker' => 9],
                    'comets' => true,
                    'cometOptions' => ['count' => 3, 'speed' => 5, 'color' => '#ffd54f', 'glow' => 6, 'tail' => 12, 'delay' => 10, 'collide' => 5],
                    'repel' => false,
                ],
            ])

            <div class="relative z-10">
                <h1 class="text-4xl font-bold tracking-tight text-balance text-foreground md:text-5xl">
                    O teu catálogo de <span class="text-gradient">jogos</span>
                </h1>
                <p class="mt-3 max-w-xl text-pretty text-muted-foreground md:text-lg">
                    Mobile, PC e consolas num só sítio. Descobre jogos, compara-os e lê o que a comunidade pensa de cada um.
                </p>
            </div>
            <dl class="relative z-10 flex gap-8 rounded-2xl bg-background/40 px-5 py-4 backdrop-blur-md">
                @foreach ([
                    ['rotulo' => 'Jogos', 'valor' => $totalJogos, 'cor' => 'text-foreground'],
                    ['rotulo' => 'Estúdios', 'valor' => $totalEstudios, 'cor' => 'text-foreground'],
                    ['rotulo' => 'Reviews', 'valor' => $totalReviews, 'cor' => 'text-foreground'],
                ] as $numero)
                    <div>
                        <dt class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">{{ $numero['rotulo'] }}</dt>
                        <dd class="mt-1 font-display text-3xl font-bold tabular-nums {{ $numero['cor'] }}" data-contar="{{ $numero['valor'] }}">{{ $numero['valor'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </header>

        {{-- Montra: os jogos em destaque, com as imagens a ocupar o palco.
             Troca a cada 6 s (pausa com o rato), ver resources/js/movimento.js --}}
        @if ($emDestaque->isNotEmpty())
            @php $montra = $emDestaque->take(5); @endphp
            <section data-montra data-tempo="6000" tabindex="-1" aria-roledescription="carrossel" aria-label="Jogos em destaque"
                class="montra relative isolate min-h-[26rem] overflow-hidden rounded-3xl border border-border bg-card-solid md:min-h-[32rem]">
                @foreach ($montra as $jogo)
                    <article @class(['montra__slide absolute inset-0', 'is-ativa' => $loop->first]) data-jogo-id="{{ $jogo->id }}"
                        aria-roledescription="slide" aria-label="{{ $loop->iteration }} de {{ $montra->count() }}: {{ $jogo->nome }}">
                        <img src="{{ asset('storage/' . $jogo->capa) }}" alt="" decoding="async"
                            @if (! $loop->first) loading="lazy" @endif
                            class="montra__imagem absolute inset-0 h-full w-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-r from-background via-background/70 to-transparent md:via-background/40"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-background via-transparent to-background/30"></div>

                        <div class="montra__texto relative z-10 flex h-full max-w-2xl flex-col justify-end gap-3 p-6 pb-28 md:p-10 md:pb-32">
                            <p class="flex items-center gap-2 text-xs font-semibold tracking-wider text-primary uppercase">
                                <span class="h-px w-6 bg-primary"></span> Em destaque
                            </p>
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
                            <a href="{{ route('plataformas.show', $familia->familia) }}" data-revelar style="--i: {{ $loop->index }}"
                                class="cartao-jogo group relative flex flex-col gap-3 overflow-hidden rounded-2xl border border-border bg-card-solid p-4">
                                <i data-lucide="{{ $familia->icone }}" class="h-6 w-6 text-primary transition-transform group-hover:scale-110"></i>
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
                        <a href="{{ route('jogos.porEstudio', $estudio->id) }}" data-revelar style="--i: {{ $loop->index }}"
                            class="cartao-jogo group flex flex-col overflow-hidden rounded-2xl border border-border bg-card-solid">
                            @include('partials.mosaico-capas', ['capas' => $estudio->capas, 'classes' => 'h-32'])
                            <span class="relative -mt-6 flex items-end gap-3 px-4 pb-4">
                                @include('partials.avatar', [
                                    'nome' => $estudio->nome,
                                    'id' => $estudio->id,
                                    'foto' => $estudio->logo,
                                    'forma' => 'quadrado',
                                    'classes' => 'h-11 w-11 shrink-0 rounded-xl text-base shadow-lg ring-4 ring-card-solid',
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
