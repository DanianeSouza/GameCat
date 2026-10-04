@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')
    @php
        $ehAdmin = Auth::user()->can('gerir-catalogo');
        $ehModerador = ! $ehAdmin && Auth::user()->can('moderar');
    @endphp

    <div class="animate-fade-in space-y-8">
        {{-- Cabeçalho --}}
        <div class="page-header">
            <div class="pointer-events-none absolute top-0 right-0 h-64 w-64 translate-x-1/3 -translate-y-1/2 rounded-full bg-primary/10 blur-[80px]"></div>
            {{-- Constelação de pontos ligados (resources/js/cenas/constelacao.js) --}}
            @include('partials.animacao', [
                'nome' => 'constelacao',
                'classes' => 'absolute inset-y-0 right-0 w-full md:w-2/3 [mask-image:linear-gradient(to_left,black_45%,transparent)]',
            ])
            <div class="relative z-10">
                <h1 class="page-title">
                    @if ($ehAdmin)
                        Bem-vindo de volta, <span class="text-gradient">{{ Auth::user()->name }}</span>.
                    @else
                        Olá, <span class="text-gradient">{{ Auth::user()->name }}</span>.
                    @endif
                </h1>
                <p class="page-subtitle">
                    @if ($ehAdmin)
                        Visão geral do catálogo. Acompanha lançamentos, modera avaliações e gere estúdios e jogos.
                    @elseif ($ehModerador)
                        Bem-vindo ao teu painel. Como moderador, podes gerir a fila de denúncias de reviews.
                    @else
                        Bem-vindo ao teu painel. Aqui encontras as tuas reviews e os teus jogos favoritos.
                    @endif
                </p>
            </div>
            <div class="relative z-10 shrink-0">
                @if ($ehAdmin)
                    <a href="{{ route('jogos.create') }}" class="btn-primary">
                        <i data-lucide="plus" class="h-4 w-4"></i> Adicionar Jogo
                    </a>
                @elseif ($ehModerador)
                    <a href="{{ route('admin.denuncias.index') }}" class="btn-secondary">
                        <i data-lucide="shield-alert" class="h-4 w-4 text-gold"></i> Ver denúncias
                    </a>
                @else
                    <a href="{{ route('jogos.index') }}" class="btn-primary">
                        <i data-lucide="gamepad-2" class="h-4 w-4"></i> Explorar jogos
                    </a>
                @endif
            </div>
        </div>

        @if ($ehAdmin)
            {{-- Estatísticas --}}
            @php
                $estatisticas = [
                    ['nome' => 'Total Jogos', 'valor' => $totalJogos, 'variacao' => '+' . $jogosNovosMes, 'icone' => 'gamepad-2', 'cor' => 'text-cyan', 'fundo' => 'bg-cyan/10', 'desce' => false],
                    ['nome' => 'Estúdios', 'valor' => $totalEstudios, 'variacao' => '+' . $estudiosNovosMes, 'icone' => 'building', 'cor' => 'text-violet', 'fundo' => 'bg-violet/10', 'desce' => false],
                    [
                        'nome' => 'Total Reviews',
                        'valor' => $totalReviews >= 1000 ? number_format($totalReviews / 1000, 1) . 'k' : $totalReviews,
                        'variacao' => '+' . $reviewsNovasMes,
                        'icone' => 'message-square', 'cor' => 'text-gold', 'fundo' => 'bg-gold/10', 'desce' => false,
                    ],
                    [
                        'nome' => 'Avaliação Média',
                        'valor' => $avgRatingGeral,
                        'variacao' => ($avgRatingDeltaMes >= 0 ? '+' : '') . $avgRatingDeltaMes,
                        'icone' => 'star', 'cor' => 'text-primary', 'fundo' => 'bg-primary/10', 'desce' => $avgRatingDeltaMes < 0,
                    ],
                ];
            @endphp
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($estatisticas as $estatistica)
                    <div class="glass-card glass-card-hover group relative overflow-hidden rounded-2xl p-5 md:p-6">
                        <div class="absolute -top-6 -right-6 h-24 w-24 rounded-full opacity-20 blur-2xl transition-opacity group-hover:opacity-40 {{ $estatistica['fundo'] }}"></div>
                        <div class="relative z-10 flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold text-muted-foreground">{{ $estatistica['nome'] }}</span>
                            <span class="rounded-xl p-2.5 {{ $estatistica['fundo'] }}">
                                <i data-lucide="{{ $estatistica['icone'] }}" class="h-5 w-5 {{ $estatistica['cor'] }}"></i>
                            </span>
                        </div>
                        <div class="relative z-10 mt-4 flex flex-col gap-1">
                            <span class="font-display text-3xl font-bold text-foreground tabular-nums md:text-4xl">{{ $estatistica['valor'] }}</span>
                            <span @class(['flex items-center text-xs font-medium', 'text-primary' => ! $estatistica['desce'], 'text-danger' => $estatistica['desce']])>
                                <i data-lucide="{{ $estatistica['desce'] ? 'trending-down' : 'trending-up' }}" class="mr-1 h-3 w-3"></i>
                                {{ $estatistica['variacao'] }} este mês
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Top avaliados + Estúdios em foco --}}
            <div class="grid gap-4 lg:grid-cols-3">
                <section class="glass-card flex flex-col gap-6 rounded-2xl p-6 md:p-8 lg:col-span-2">
                    <div class="flex items-center justify-between">
                        <h2 class="section-title">
                            <i data-lucide="star" class="h-5 w-5 text-gold"></i> Top Avaliados
                        </h2>
                        <a href="{{ route('jogos.index') }}" class="text-sm font-semibold text-primary hover:text-primary/80">Ver todos</a>
                    </div>

                    @if ($topJogos->isNotEmpty())
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($topJogos as $jogo)
                                @include('dashboard.partials.cartao-jogo', ['jogo' => $jogo, 'posicao' => $loop->iteration])
                            @endforeach
                        </div>
                    @else
                        <p class="empty-state">
                            <i data-lucide="star" class="h-6 w-6"></i>
                            Ainda não há reviews suficientes para um top.
                        </p>
                    @endif
                </section>

                <section class="glass-card flex flex-col gap-6 rounded-2xl p-6 md:p-8">
                    <h2 class="section-title">
                        <i data-lucide="building" class="h-5 w-5 text-violet"></i> Estúdios em Foco
                    </h2>
                    <div class="flex flex-col gap-3">
                        @forelse ($estudiosEmFoco as $estudio)
                            <a href="{{ route('jogos.porEstudio', $estudio->id) }}"
                                class="group flex items-center gap-4 rounded-xl border border-transparent p-3 transition-all hover:border-border hover:bg-secondary/40">
                                @include('partials.avatar', [
                                    'nome' => $estudio->nome,
                                    'id' => $estudio->id,
                                    'foto' => $estudio->logo,
                                    'forma' => 'quadrado',
                                    'classes' => 'h-12 w-12 rounded-xl text-lg shadow-lg',
                                ])
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-bold text-foreground group-hover:text-primary">{{ $estudio->nome }}</span>
                                    <span class="block truncate text-xs font-medium text-muted-foreground">
                                        {{ $estudio->jogos_count }} {{ $estudio->jogos_count == 1 ? 'jogo' : 'jogos' }}
                                    </span>
                                </span>
                            </a>
                        @empty
                            <p class="empty-state">Ainda não há estúdios registados.</p>
                        @endforelse
                    </div>
                    <a href="{{ route('estudios.index') }}" class="btn-secondary mt-auto w-full">Explorar Diretório</a>
                </section>
            </div>

            {{-- Gráfico de reviews --}}
            <section class="glass-card rounded-2xl p-6 md:p-8">
                <div class="mb-6 flex items-center justify-between gap-4">
                    <h2 class="section-title">
                        <i data-lucide="trending-up" class="h-5 w-5 text-primary"></i> Reviews nos últimos 30 dias
                    </h2>
                    <span class="chip-muted">{{ array_sum($reviewsPorDia) }} no total</span>
                </div>
                <div class="relative h-64">
                    <canvas id="graficoReviews" data-dias='@json($reviewsPorDia)' aria-label="Gráfico de reviews criadas por dia nos últimos 30 dias" role="img"></canvas>
                </div>
            </section>
        @endif

        {{-- Reviews e favoritos do próprio utilizador --}}
        <div class="grid gap-4 lg:grid-cols-2">
            <section class="glass-card flex flex-col gap-5 rounded-2xl p-6 md:p-8">
                <h2 class="section-title">
                    <i data-lucide="message-square" class="h-5 w-5 text-primary"></i> As tuas Reviews
                </h2>
                <div class="flex flex-col gap-3">
                    @forelse ($minhasReviews as $review)
                        <article class="rounded-xl border border-border bg-background/60 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('jogos.show', $review->jogo_id) }}" class="font-display font-bold text-foreground hover:text-cyan">
                                    {{ $review->jogo_nome }}
                                </a>
                                @include('partials.estrelas', ['rating' => $review->rating, 'tamanho' => 'h-3.5 w-3.5'])
                            </div>
                            @if ($review->comentario)
                                <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-foreground/80">{{ $review->comentario }}</p>
                            @endif
                        </article>
                    @empty
                        <div class="empty-state">
                            <i data-lucide="message-square" class="h-6 w-6"></i>
                            <p>Ainda não deixaste nenhuma review.</p>
                            <a href="{{ route('estudios.index') }}" class="link">Explora os estúdios e avalia um jogo</a>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="glass-card flex flex-col gap-5 rounded-2xl p-6 md:p-8">
                <h2 class="section-title">
                    <i data-lucide="heart" class="h-5 w-5 text-danger"></i> Os teus Favoritos
                </h2>
                <div class="flex flex-col gap-2">
                    @forelse ($meusFavoritos as $favorito)
                        <a href="{{ route('jogos.show', $favorito->id) }}" data-jogo-id="{{ $favorito->id }}"
                            class="group flex items-center gap-3 rounded-xl border border-transparent p-2 transition-all hover:border-border hover:bg-secondary/40">
                            @include('partials.capa', [
                                'imagem' => $favorito->capa,
                                'nome' => $favorito->nome,
                                'id' => $favorito->id,
                                'decorativa' => true,
                                'classes' => 'h-12 w-12 shrink-0 rounded-lg',
                                'icone' => 'h-5 w-5',
                            ])
                            <span class="truncate font-bold text-foreground group-hover:text-primary">{{ $favorito->nome }}</span>
                        </a>
                    @empty
                        <div class="empty-state">
                            <i data-lucide="heart" class="h-6 w-6"></i>
                            <p>Ainda não marcaste nenhum jogo como favorito.</p>
                            <a href="{{ route('jogos.index') }}" class="link">Explora o catálogo</a>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

@endsection
