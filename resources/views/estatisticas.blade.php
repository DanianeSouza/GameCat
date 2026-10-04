@extends('layouts.dashboard')

@section('title', 'Estatísticas')

{{--
    Estatísticas do catálogo, com gráficos feitos só com HTML e CSS (sem
    bibliotecas): cada barra é um elemento com --p = valor / máximo.
    Os números aparecem sempre em texto, por isso os gráficos também são
    lidos por leitores de ecrã. As barras crescem quando entram no ecrã
    (data-revelar, ver app.css "Gráficos").
--}}
@section('content')
    @php
        $maxGenero = max($porGenero->max('total') ?? 0, 1);
        $maxAno = max($porAno->max('total') ?? 0, 1);
        $maxEstudio = max($topEstudios->max('total') ?? 0, 1);
        $maxEstrelas = max($porEstrelas->max('total') ?? 0, 1);
        $totalPegi = max($porPegi->sum('total'), 1);

        // Fatias do donut PEGI: cada uma começa onde a anterior acabou
        $coresPegi = ['#4d8dff', '#38c8ff', '#ffd54f', '#ff3ec9', '#ff5252', '#64748b'];
        $inicio = 0;
        $fatias = $porPegi->values()->map(function ($linha, $i) use (&$inicio, $totalPegi, $coresPegi) {
            $fim = $inicio + $linha->total / $totalPegi * 100;
            $fatia = (object) ['rotulo' => $linha->rotulo, 'total' => $linha->total, 'cor' => $coresPegi[$i % count($coresPegi)], 'de' => $inicio, 'ate' => $fim];
            $inicio = $fim;

            return $fatia;
        });
        $gradientePegi = $fatias->map(fn ($f) => "{$f->cor} {$f->de}% {$f->ate}%")->implode(', ');
    @endphp

    <div class="animate-fade-in space-y-8">
        <header class="page-header">
            {{-- Barras e linha de tendência animadas (resources/js/cenas/grafico.js) --}}
            @include('partials.animacao', [
                'nome' => 'grafico',
                'classes' => 'absolute inset-y-0 right-0 hidden w-1/2 opacity-70 md:block [mask-image:linear-gradient(to_left,black_55%,transparent)]',
            ])
            <div class="relative">
                <h1 class="page-title">O catálogo em <span class="text-gradient">números</span></h1>
                <p class="page-subtitle">Géneros, anos de lançamento, plataformas, estúdios e o que a comunidade acha dos jogos.</p>
            </div>
        </header>

        @if ($totalJogos === 0)
            <p class="empty-state">
                <i data-lucide="chart-column" class="h-6 w-6"></i>
                Ainda não há jogos no catálogo. Importa-os com <code>php artisan jogos:importar</code>.
            </p>
        @else
            {{-- Números principais --}}
            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ([
                    ['rotulo' => 'Jogos', 'valor' => $totalJogos, 'icone' => 'gamepad-2', 'cor' => 'text-primary'],
                    ['rotulo' => 'Estúdios', 'valor' => $totalEstudios, 'icone' => 'building', 'cor' => 'text-violet'],
                    ['rotulo' => 'Reviews', 'valor' => $totalReviews, 'icone' => 'message-square', 'cor' => 'text-cyan'],
                    ['rotulo' => 'Média das reviews', 'valor' => $mediaGeral ? number_format($mediaGeral, 1) : '—', 'sufixo' => $mediaGeral ? ' / 5' : '', 'icone' => 'star', 'cor' => 'text-gold'],
                ] as $numero)
                    <div data-revelar style="--i: {{ $loop->index }}" class="rounded-2xl border border-border bg-card-solid p-5">
                        <dt class="flex items-center gap-2 text-sm font-semibold text-muted-foreground">
                            <i data-lucide="{{ $numero['icone'] }}" class="h-4 w-4 {{ $numero['cor'] }}"></i> {{ $numero['rotulo'] }}
                        </dt>
                        <dd class="mt-3 font-display text-3xl font-bold text-foreground tabular-nums md:text-4xl">
                            <span @if (is_numeric($numero['valor'])) data-contar="{{ $numero['valor'] }}" @endif>{{ $numero['valor'] }}</span>{{ $numero['sufixo'] ?? '' }}
                        </dd>
                    </div>
                @endforeach
            </dl>

            {{-- Lançamentos por ano: gráfico de colunas --}}
            <section data-revelar class="grafico rounded-2xl border border-border bg-card-solid p-5 md:p-6" aria-labelledby="titulo-anos">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="titulo-anos" class="section-title">Lançamentos por ano</h2>
                    <p class="text-sm text-muted-foreground">{{ $porAno->first()->ano }}–{{ $porAno->last()->ano }}</p>
                </div>
                <ol class="mt-6 flex h-56 items-end gap-1 sm:gap-1.5">
                    @foreach ($porAno as $linha)
                        <li class="group/coluna relative flex h-full min-w-0 flex-1 flex-col justify-end" title="{{ $linha->ano }}: {{ $linha->total }} {{ $linha->total == 1 ? 'jogo' : 'jogos' }}">
                            <span class="mb-1 hidden text-center text-[10px] font-bold text-foreground tabular-nums group-hover/coluna:block">{{ $linha->total }}</span>
                            <span class="grafico__coluna block rounded-t-md bg-gradient-to-t from-primary/40 to-primary group-hover/coluna:to-cyan"
                                style="--p: {{ $linha->total / $maxAno }}; --i: {{ $loop->index }}"></span>
                            <span class="sr-only">{{ $linha->ano }}: {{ $linha->total }} {{ $linha->total == 1 ? 'jogo' : 'jogos' }}</span>
                        </li>
                    @endforeach
                </ol>
                {{-- Eixo: só alguns anos, para não encavalitar --}}
                <div class="mt-2 flex gap-1 text-[10px] text-muted-foreground tabular-nums sm:gap-1.5" aria-hidden="true">
                    @foreach ($porAno as $linha)
                        <span class="min-w-0 flex-1 text-center">{{ $loop->first || $loop->last || $linha->ano % 5 === 0 ? $linha->ano : '' }}</span>
                    @endforeach
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-2">
                {{-- Géneros --}}
                <section data-revelar class="grafico rounded-2xl border border-border bg-card-solid p-5 md:p-6" aria-labelledby="titulo-generos">
                    <h2 id="titulo-generos" class="section-title">Jogos por género</h2>
                    <ul class="mt-5 space-y-3">
                        @foreach ($porGenero as $linha)
                            <li>
                                <a href="{{ route('jogos.index', ['genero' => $linha->rotulo]) }}" class="group/barra block">
                                    <span class="flex justify-between gap-2 text-sm">
                                        <span class="font-semibold text-foreground group-hover/barra:text-primary">{{ $linha->rotulo }}</span>
                                        <span class="text-muted-foreground tabular-nums">{{ $linha->total }}</span>
                                    </span>
                                    <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-secondary">
                                        <span class="grafico__barra block h-full rounded-full bg-primary" style="--p: {{ $linha->total / $maxGenero }}; --i: {{ $loop->index }}"></span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Estúdios com mais jogos --}}
                <section data-revelar class="grafico rounded-2xl border border-border bg-card-solid p-5 md:p-6" aria-labelledby="titulo-estudios">
                    <h2 id="titulo-estudios" class="section-title">Estúdios com mais jogos</h2>
                    <ol class="mt-5 space-y-3">
                        @foreach ($topEstudios as $estudio)
                            <li>
                                <a href="{{ route('jogos.porEstudio', $estudio->id) }}" class="group/barra flex items-center gap-3">
                                    <span class="w-5 text-right text-xs font-bold text-muted-foreground tabular-nums">{{ $loop->iteration }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex justify-between gap-2 text-sm">
                                            <span class="truncate font-semibold text-foreground group-hover/barra:text-violet">{{ $estudio->nome }}</span>
                                            <span class="text-muted-foreground tabular-nums">{{ $estudio->total }}</span>
                                        </span>
                                        <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-secondary">
                                            <span class="grafico__barra block h-full rounded-full bg-violet" style="--p: {{ $estudio->total / $maxEstudio }}; --i: {{ $loop->index }}"></span>
                                        </span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>

                {{-- PEGI: donut com conic-gradient --}}
                <section data-revelar class="grafico rounded-2xl border border-border bg-card-solid p-5 md:p-6" aria-labelledby="titulo-pegi">
                    <h2 id="titulo-pegi" class="section-title">Classificação etária (PEGI)</h2>
                    <div class="mt-5 flex flex-col items-center gap-6 sm:flex-row">
                        <div class="grafico__donut relative h-40 w-40 shrink-0 rounded-full" style="background: conic-gradient({{ $gradientePegi }})" aria-hidden="true">
                            <span class="absolute inset-5 flex flex-col items-center justify-center rounded-full bg-card-solid">
                                <span class="font-display text-2xl font-bold tabular-nums">{{ $totalJogos }}</span>
                                <span class="text-xs text-muted-foreground">jogos</span>
                            </span>
                        </div>
                        <ul class="grid w-full grid-cols-2 gap-x-4 gap-y-2 text-sm">
                            @foreach ($fatias as $fatia)
                                <li class="flex items-center gap-2">
                                    <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $fatia->cor }}"></span>
                                    <span class="flex-1 font-semibold">{{ $fatia->rotulo }}</span>
                                    <span class="text-muted-foreground tabular-nums">{{ $fatia->total }}
                                        <span class="text-xs">({{ round($fatia->total / $totalPegi * 100) }}%)</span></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>

                {{-- Reviews por número de estrelas + plataformas --}}
                <section data-revelar class="grafico rounded-2xl border border-border bg-card-solid p-5 md:p-6" aria-labelledby="titulo-estrelas">
                    <h2 id="titulo-estrelas" class="section-title">Avaliações da comunidade</h2>
                    @if ($totalReviews === 0)
                        <p class="mt-5 text-sm text-muted-foreground">Ainda não há reviews. Abre um jogo e sê o primeiro a avaliar.</p>
                    @else
                        <ul class="mt-5 space-y-2.5">
                            @foreach ($porEstrelas as $linha)
                                <li class="flex items-center gap-3 text-sm">
                                    <span class="flex w-10 items-center gap-1 font-semibold text-gold tabular-nums">
                                        {{ $linha->estrelas }} <i data-lucide="star" class="h-3.5 w-3.5 fill-gold"></i>
                                    </span>
                                    <span class="block h-2 flex-1 overflow-hidden rounded-full bg-secondary">
                                        <span class="grafico__barra block h-full rounded-full bg-gold" style="--p: {{ $linha->total / $maxEstrelas }}; --i: {{ $loop->index }}"></span>
                                    </span>
                                    <span class="w-8 text-right text-muted-foreground tabular-nums">{{ $linha->total }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                </section>

                {{-- Jogos por plataforma (família) --}}
                <section data-revelar class="grafico rounded-2xl border border-border bg-card-solid p-5 md:p-6" aria-labelledby="titulo-plataformas">
                    <h2 id="titulo-plataformas" class="section-title">Jogos por plataforma</h2>
                    @php $maxPlataforma = max($porPlataforma->max('total') ?? 0, 1); @endphp
                    <ul class="mt-5 space-y-3">
                        @foreach ($porPlataforma as $linha)
                            <li>
                                <a href="{{ route('plataformas.show', $linha->familia) }}" class="group/barra block">
                                    <span class="flex justify-between gap-2 text-sm">
                                        <span class="font-semibold text-foreground group-hover/barra:text-primary">{{ $linha->rotulo }}</span>
                                        <span class="text-muted-foreground tabular-nums">{{ $linha->total }}</span>
                                    </span>
                                    <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-secondary">
                                        <span class="grafico__barra block h-full rounded-full bg-cyan" style="--p: {{ $linha->total / $maxPlataforma }}; --i: {{ $loop->index }}"></span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Editoras com mais jogos --}}
                <section data-revelar class="grafico rounded-2xl border border-border bg-card-solid p-5 md:p-6" aria-labelledby="titulo-editoras">
                    <h2 id="titulo-editoras" class="section-title">Editoras com mais jogos</h2>
                    @if ($topEditoras->isEmpty())
                        <p class="mt-5 text-sm text-muted-foreground">Ainda não há editoras. Aparecem depois de importar o catálogo da RAWG.</p>
                    @else
                        @php $maxEditora = max($topEditoras->max('total'), 1); @endphp
                        <ol class="mt-5 space-y-3">
                            @foreach ($topEditoras as $editora)
                                <li>
                                    <a href="{{ route('editoras.show', $editora->id) }}" class="group/barra flex items-center gap-3">
                                        <span class="w-5 text-right text-xs font-bold text-muted-foreground tabular-nums">{{ $loop->iteration }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex justify-between gap-2 text-sm">
                                                <span class="truncate font-semibold text-foreground group-hover/barra:text-primary">{{ $editora->nome }}</span>
                                                <span class="text-muted-foreground tabular-nums">{{ $editora->total }}</span>
                                            </span>
                                            <span class="mt-1.5 block h-2 overflow-hidden rounded-full bg-secondary">
                                                <span class="grafico__barra block h-full rounded-full bg-primary" style="--p: {{ $editora->total / $maxEditora }}; --i: {{ $loop->index }}"></span>
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>
        @endif
    </div>
@endsection
