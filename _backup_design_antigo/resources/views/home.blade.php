@extends('layouts.dashboard')

@section('content')
    <div class="page-hero hero-split hero-split-animated">
        <div id="tornado-hero-root" class="tornado-hero-root"></div>
        <div class="hero-split-text">
            <h1>O Teu Catálogo <span class="text-gradient">Xbox</span></h1>
            <a href="{{ route('estudios.index') }}" class="btn btn-primary mt-4">Ver todos os estúdios</a>
        </div>
        <div class="stat-stack">
            <div class="stat-card stat-card-inline">
                <span class="stat-label">Jogos Registados</span>
                <span class="stat-value">{{ $totalJogos }}</span>
            </div>
            <div class="stat-card stat-card-inline stat-green">
                <span class="stat-label">Estúdios Ativos</span>
                <span class="stat-value">{{ $totalEstudios }}</span>
            </div>
            <div class="stat-card stat-card-inline stat-violet">
                <span class="stat-label">Avaliações</span>
                <span class="stat-value">{{ $totalReviews }}</span>
            </div>
        </div>
    </div>

    @if($topJogos->count())
        <div class="section-heading mb-3">
            <h4>★ Mais bem avaliados</h4>
        </div>
        <div class="top-games-grid mb-4">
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
                        <span class="card-meta">{{ $jogo->estudio_nome }} · {{ $jogo->total_reviews }} review{{ $jogo->total_reviews == 1 ? '' : 's' }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <div class="section-heading mb-3">
        <h4>⌂ Em destaque</h4>
    </div>
    @php
        $destaquesGaleria = $destaques->map(function ($estudio) {
            return [
                'src' => $estudio->logo
                    ? asset('storage/' . $estudio->logo)
                    : 'https://placehold.co/400x400/12181a/5dd45d?text=' . urlencode($estudio->nome),
                'link' => route('jogos.porEstudio', $estudio->id),
            ];
        })->values();
    @endphp
    @if($destaquesGaleria->count())
        <div class="home-destaques-gallery-wrap mb-4">
            <div id="home-destaques-gallery-root"></div>
        </div>
        <script>window.__HOME_DESTAQUES_IMAGES = @json($destaquesGaleria);</script>
    @else
        <p class="card-meta">Ainda não há estúdios registados.</p>
    @endif

    @push('scripts')
        @vite(['resources/js/react/home-hero.jsx', 'resources/js/react/home-destaques-gallery.jsx'])
    @endpush
@endsection
