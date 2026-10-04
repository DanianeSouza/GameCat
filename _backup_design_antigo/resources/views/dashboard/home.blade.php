@extends('layouts.dashboard')

@section('content')
    <div class="page-hero page-hero-with-action">
        <div>
            <h1>
                @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                    Bem-vindo de volta, <span class="text-gradient">{{ Auth::user()->name }}</span>.
                @else
                    Olá, <span class="text-gradient">{{ Auth::user()->name }}</span>
                @endif
            </h1>
            @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                <p>Visão geral do ecossistema Xbox. Acompanha lançamentos, modera avaliações e gere os estúdios da rede.</p>
            @elseif (Auth::user()->user_type == \App\Models\User::USER_MODERATOR)
                <p>Bem-vindo de volta ao teu painel de controlo. És moderador — podes gerir a fila de denúncias de reviews.</p>
            @else
                <p>Bem-vindo de volta ao teu painel de controlo. És utilizador normal — podes editar jogos.</p>
            @endif
        </div>
        @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
            <a href="{{ route('jogos.create') }}" class="btn btn-primary page-hero-action">+ Adicionar Jogo</a>
        @endif
    </div>

    @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
        <div class="stat-row mb-4">
            <div class="stat-card">
                <div class="stat-card-head">
                    <span class="stat-label">Total Jogos</span>
                    <span class="stat-card-icon stat-card-icon-cyan">
                        <span class="icon-shape icon-triangle"></span>
                    </span>
                </div>
                <span class="stat-value">{{ $totalJogos }}</span>
                <span class="stat-trend">↗ +{{ $jogosNovosMes }} este mês</span>
            </div>
            <div class="stat-card">
                <div class="stat-card-head">
                    <span class="stat-label">Estúdios</span>
                    <span class="stat-card-icon stat-card-icon-violet">
                        <span class="icon-shape icon-circle-outline"></span>
                    </span>
                </div>
                <span class="stat-value">{{ $totalEstudios }}</span>
                <span class="stat-trend">↗ +{{ $estudiosNovosMes }} este mês</span>
            </div>
            <div class="stat-card">
                <div class="stat-card-head">
                    <span class="stat-label">Total Reviews</span>
                    <span class="stat-card-icon stat-card-icon-gold">
                        <span class="icon-shape icon-dots"></span>
                    </span>
                </div>
                <span class="stat-value">{{ $totalReviews >= 1000 ? number_format($totalReviews / 1000, 1) . 'k' : $totalReviews }}</span>
                <span class="stat-trend">↗ +{{ $reviewsNovasMes }} este mês</span>
            </div>
            <div class="stat-card">
                <div class="stat-card-head">
                    <span class="stat-label">Avaliação Média</span>
                    <span class="stat-card-icon stat-card-icon-green">★</span>
                </div>
                <span class="stat-value">{{ $avgRatingGeral }}</span>
                <span class="stat-trend {{ $avgRatingDeltaMes < 0 ? 'stat-trend-down' : '' }}">
                    {{ $avgRatingDeltaMes < 0 ? '↘' : '↗' }} {{ $avgRatingDeltaMes >= 0 ? '+' : '' }}{{ $avgRatingDeltaMes }} este mês
                </span>
            </div>
        </div>
    @endif

    @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
        <div class="dashboard-columns dashboard-columns-focus mb-4">
            <div class="dashboard-panel">
                <div class="section-heading mb-3">
                    <h4>★ Top Avaliados</h4>
                    <a href="{{ route('jogos.index') }}">Ver todos</a>
                </div>
                @if($topJogos->isNotEmpty())
                    <div class="top-games-grid">
                        @foreach($topJogos as $jogo)
                            <a href="{{ route('jogos.show', $jogo->id) }}" class="top-game-card">
                                <div class="top-game-cover">
                                    @if($loop->first)
                                        <span class="top-game-tag">Top Rated</span>
                                    @elseif($loop->iteration == 2)
                                        <span class="top-game-tag top-game-tag-trending">Trending</span>
                                    @endif
                                    <img src="{{ $jogo->capa ? asset('storage/' . $jogo->capa) : 'https://placehold.co/400x260/12181a/5dd45d?text=' . urlencode($jogo->nome) }}"
                                        alt="{{ $jogo->nome }}">
                                    <span class="top-game-rating">★ {{ round($jogo->media, 1) }}</span>
                                </div>
                                <div class="top-game-info">
                                    <strong>{{ $jogo->nome }}</strong>
                                    <span class="card-meta">{{ $jogo->estudio_nome }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="card-meta">Ainda não há reviews suficientes para um top.</p>
                @endif
            </div>

            <div class="dashboard-panel">
                <div class="section-heading mb-3">
                    <h4>⌂ Estúdios em Foco</h4>
                </div>
                @forelse($estudiosEmFoco as $estudio)
                    @php $corIndex = $estudio->id % 4; @endphp
                    <a href="{{ route('jogos.porEstudio', $estudio->id) }}" class="studio-focus-row">
                        <span class="studio-focus-avatar studio-focus-avatar-{{ $corIndex }}">
                            {{ strtoupper(substr($estudio->nome, 0, 1)) }}
                        </span>
                        <span class="studio-focus-info">
                            <strong>{{ $estudio->nome }}</strong>
                            <span class="card-meta">{{ $estudio->jogos_count }} jogos</span>
                        </span>
                    </a>
                @empty
                    <p class="card-meta">Ainda não há estúdios registados.</p>
                @endforelse
                <a href="{{ route('estudios.index') }}" class="btn btn-outline-light btn-sm mt-2 w-100 text-center">Explorar Diretório</a>
            </div>
        </div>
    @endif

    @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
        <div class="dashboard-panel mb-4">
            <h4 class="mb-3">Reviews nos Últimos 30 Dias</h4>
            <canvas id="graficoReviews" height="80"></canvas>
        </div>
    @endif

    <div class="dashboard-columns">

        <div class="dashboard-panel">
            <h4 class="mb-3">As tuas Reviews</h4>
            @forelse($minhasReviews as $review)
                <div class="review-card">
                    <div class="review-card-head">
                        <a href="{{ route('jogos.show', $review->jogo_id) }}">{{ $review->jogo_nome }}</a>
                        <span class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                    </div>
                    @if($review->comentario)
                        <p class="review-card-comment">{{ $review->comentario }}</p>
                    @endif
                </div>
            @empty
                <p class="card-meta">Ainda não deixaste nenhuma review. <a href="{{ route('estudios.index') }}">Explora os estúdios</a>
                    e avalia um jogo.</p>
            @endforelse
        </div>

        <div class="dashboard-panel">
            <h4 class="mb-3">Os teus Favoritos</h4>
            @forelse($meusFavoritos as $favorito)
                <div class="rating-row">
                    <a href="{{ route('jogos.show', $favorito->id) }}">{{ $favorito->nome }}</a>
                </div>
            @empty
                <p class="card-meta">Ainda não marcaste nenhum jogo como favorito. <a href="{{ route('jogos.index') }}">Explora o catálogo</a>.</p>
            @endforelse
        </div>
    </div>

    @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
        @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
            <script>
                // Dados de reviews por dia (últimos 30 dias), preparados no DashboardController
                const reviewsPorDiaLabels = {!! json_encode(array_keys($reviewsPorDia)) !!};
                const reviewsPorDiaValores = {!! json_encode(array_values($reviewsPorDia)) !!};

                new Chart(document.getElementById('graficoReviews'), {
                    type: 'line',
                    data: {
                        labels: reviewsPorDiaLabels,
                        datasets: [{
                            label: 'Reviews criadas',
                            data: reviewsPorDiaValores,
                            borderColor: '#00e676',
                            backgroundColor: 'rgba(0, 230, 118, 0.15)',
                            tension: 0.3,
                            fill: true,
                        }],
                    },
                    options: {
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0 },
                            },
                        },
                        plugins: {
                            legend: { display: false },
                        },
                    },
                });
            </script>
        @endpush
    @endif
@endsection
