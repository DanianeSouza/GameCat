@extends('layouts.dashboard')

@section('content')
    <div class="page-hero">
        <h1>{{ $utilizador->name }}</h1>
        <p>Membro desde {{ \Carbon\Carbon::parse($utilizador->created_at)->format('d/m/Y') }}</p>
    </div>

    <div class="stat-row mb-4">
        <div class="stat-card stat-green">
            <span class="stat-label">Reviews Escritas</span>
            <span class="stat-value">{{ $reviews->count() }}</span>
        </div>
        <div class="stat-card stat-violet">
            <span class="stat-label">Média das Notas Dadas</span>
            <span class="stat-value">{{ $mediaDada ?? '—' }}</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Jogos Favoritos</span>
            <span class="stat-value">{{ $totalFavoritos }}</span>
        </div>
    </div>

    @if($badges->isNotEmpty())
        <div class="dashboard-panel mb-4">
            <h4 class="mb-3">Conquistas</h4>
            <div class="badges-grid">
                @foreach($badges as $badge)
                    <div class="badge-item" title="{{ $badge['descricao'] }}">
                        <span class="badge-item-icone">{{ $badge['icone'] }}</span>
                        <span class="badge-item-nome">{{ $badge['nome'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="dashboard-panel">
        <h4 class="mb-3">Reviews de {{ $utilizador->name }}</h4>
        @forelse($reviews as $review)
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
            <p class="card-meta">Ainda não escreveu nenhuma review.</p>
        @endforelse
    </div>
@endsection
