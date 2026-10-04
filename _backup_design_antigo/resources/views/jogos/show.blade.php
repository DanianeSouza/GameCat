@extends('layouts.dashboard')

@section('content')
@php
    $paletaCores = ['5dd45d', '4da6ff', 'ffb347', 'ff6b6b', 'c084fc'];
    $cor = $paletaCores[$jogo->id % count($paletaCores)];
@endphp
<div class="page-hero">
    <div class="page-hero-title-row">
        <h1>{{ $jogo->nome }}</h1>
        @auth
            <form action="{{ route('favoritos.toggle', $jogo->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn {{ $ehFavorito ? 'btn-warning' : 'btn-outline-light' }}">
                    {{ $ehFavorito ? '★ Nos favoritos' : '☆ Adicionar aos favoritos' }}
                </button>
            </form>
        @endauth
    </div>
    <p>{{ $jogo->data_lancamento }} · {{ $jogo->plataforma }} @if($jogo->genero) · {{ $jogo->genero }} @endif
        @if($jogo->pegi) · PEGI {{ $jogo->pegi }} @endif</p>
    @if($mediaRating)
        <p class="mt-2"><span class="stars-lg">★</span> Avaliação média: <strong>{{ $mediaRating }} / 5</strong> <span class="rating-chip-count">{{ $reviews->count() }} review(s)</span></p>
    @else
        <p class="mt-2">Ainda sem reviews.</p>
    @endif
</div>

<img src="{{ $jogo->capa ? asset('storage/' . $jogo->capa) : 'https://placehold.co/500x350/12181a/' . $cor . '?text=' . urlencode($jogo->nome) }}"
    class="jogo-cover mb-4">

<h5>Galeria</h5>
@if($imagensGaleria->count())
    <div class="galeria-grid mb-3">
        @foreach($imagensGaleria as $imagem)
            <div class="galeria-item">
                <img src="{{ asset('storage/' . $imagem->caminho) }}" alt="Screenshot de {{ $jogo->nome }}">
                @auth
                    <form action="{{ route('imagens.destroy', $imagem->id) }}" method="POST" class="galeria-item-remove"
                        onsubmit="return confirm('Remover esta imagem da galeria?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="Remover">&times;</button>
                    </form>
                @endauth
            </div>
        @endforeach
    </div>
@else
    <p class="card-meta mb-3">Ainda não há imagens na galeria deste jogo.</p>
@endif

@auth
    <form action="{{ route('imagens.store', $jogo->id) }}" method="POST" enctype="multipart/form-data" class="mb-4">
        @csrf
        <div class="mb-2">
            <input type="file" name="imagens[]" accept="image/*" multiple class="form-control" required>
        </div>
        <button type="submit" class="btn btn-outline-light btn-sm">Adicionar à Galeria</button>
    </form>
@endauth

@auth
    <h5>{{ $minhaReview ? 'A tua review' : 'Deixa a tua review' }}</h5>
    <form method="POST" action="{{ route('reviews.store', $jogo->id) }}" class="mb-4">
        @csrf
        <div class="mb-3">
            <label class="form-label">Rating (1 a 5)</label>
            <select name="rating" class="form-control" required>
                @for($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" {{ $minhaReview && $minhaReview->rating == $i ? 'selected' : '' }}>{{ $i }} -
                        {{ str_repeat('★', $i) }}
                    </option>
                @endfor
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Comentário (opcional)</label>
            <textarea name="comentario" class="form-control" rows="3">{{ $minhaReview ? $minhaReview->comentario : '' }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary">{{ $minhaReview ? 'Atualizar review' : 'Guardar review' }}</button>
    </form>
@else
<p><a href="{{ route('login') }}">Inicia sessão</a> para deixares a tua review.</p>
@endif

<h5>Reviews ({{ $reviews->count() }})</h5>
@forelse($reviews as $review)
    <div class="review-card">
        <div class="review-card-head">
            <a href="{{ route('users.perfil', $review->user_id) }}" class="review-card-author"><strong>{{ $review->username }}</strong></a>
            <span class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
        </div>
        @if($review->comentario)
            <p class="review-card-comment">{{ $review->comentario }}</p>
        @endif
        @auth
            @if($review->user_id == Auth::id())
                <form action="{{ route('reviews.destroy', $review->id) }}" method="POST" class="review-card-actions"
                    onsubmit="return confirm('Apagar a tua review?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Apagar a minha review</button>
                </form>
            @else
                <form action="{{ route('denuncias.store', $review->id) }}" method="POST" class="review-card-actions"
                    onsubmit="return confirm('Denunciar esta review como inadequada?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">Denunciar</button>
                </form>
            @endif
        @endauth

        <div class="respostas-review">
            @forelse($respostas->get($review->id, collect()) as $resposta)
                <div class="resposta-review-item">
                    <div class="resposta-review-head">
                        <a href="{{ route('users.perfil', $resposta->user_id) }}"><strong>{{ $resposta->username }}</strong></a>
                        @auth
                            @if($resposta->user_id == Auth::id() || Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                                <form action="{{ route('respostas.destroy', $resposta->id) }}" method="POST"
                                    onsubmit="return confirm('Apagar esta resposta?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="table-link-danger">Apagar</button>
                                </form>
                            @endif
                        @endauth
                    </div>
                    <p class="mb-0">{{ $resposta->comentario }}</p>
                </div>
            @empty
            @endforelse

            @auth
                <form action="{{ route('respostas.store', $review->id) }}" method="POST" class="resposta-review-form">
                    @csrf
                    <input type="text" name="comentario" class="form-control" placeholder="Responder a esta review..." required maxlength="500">
                    <button type="submit" class="btn btn-outline-light btn-sm">Responder</button>
                </form>
            @endauth
        </div>
    </div>
@empty
    <p class="card-meta">Sê o primeiro a avaliar este jogo.</p>
@endforelse
@endsection
