@extends('layouts.dashboard')

@section('content')
    <div class="page-toolbar page-toolbar-heading studio-directory-heading">
        <div>
            <h1 class="page-title-violet">Diretório de <span>Estúdios</span></h1>
            <p class="page-subtitle">Descobre e acompanha os criadores por trás dos teus jogos favoritos.</p>
        </div>

        @auth
            @if(Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                <a href="{{ route('estudios.create') }}" class="btn btn-outline-light">+ Novo Estúdio (Admin)</a>
            @endif
        @endauth
    </div>

    <div class="studio-search-wrap">
        <form action="{{ route('estudios.index') }}" method="get" class="studio-search-form">
            <span class="studio-search-icon">🔍</span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Pesquisar (min. 3 letras)..."
                class="form-control studio-search-input" minlength="3" title="Escreve pelo menos 3 letras para pesquisar">
            <button type="submit" class="studio-search-submit" aria-label="Procurar">🔍</button>
        </form>
    </div>

    @php
        $avatarPalette = ['#3d8bfd', '#ff5fa2', '#ff9f43', '#00e676', '#ff5252', '#b388ff'];
        $galeriaEstudios = $estudios->take(6)->map(function ($estudio) {
            return [
                'src' => $estudio->logo
                    ? asset('storage/' . $estudio->logo)
                    : 'https://placehold.co/400x400/12181a/5dd45d?text=' . urlencode($estudio->nome),
                'link' => route('jogos.porEstudio', $estudio->id),
            ];
        })->values();
    @endphp

    @if($galeriaEstudios->count())
        <div class="estudios-gallery-wrap">
            <div id="estudios-gallery-root"></div>
        </div>
        <script>window.__ESTUDIOS_GALLERY_IMAGES = @json($galeriaEstudios);</script>
    @endif

    <div class="studio-grid">
        @forelse($estudios as $estudio)
            @php $corAvatar = $avatarPalette[$estudio->id % count($avatarPalette)]; @endphp
            <div class="studio-card">
                <div class="studio-card-top">
                    <span class="studio-card-avatar" style="background: {{ $corAvatar }};">
                        {{ strtoupper(substr($estudio->nome, 0, 1)) }}
                    </span>
                </div>
                <h5 class="studio-card-name">{{ $estudio->nome }}</h5>
                <span class="studio-count-chip">{{ $estudio->jogos_count }} Jogo{{ $estudio->jogos_count == 1 ? '' : 's' }}</span>

                <div class="studio-card-divider"></div>

                <div class="studio-card-actions">
                    <a href="{{ route('jogos.porEstudio', $estudio->id) }}" class="btn btn-outline-light btn-sm w-100">Ver Jogos</a>
                    @auth
                        <form action="{{ route('estudios.seguir', $estudio->id) }}" method="POST" class="w-100">
                            @csrf
                            @php $aSeguir = $seguidos->contains($estudio->id); @endphp
                            <button type="submit" class="studio-follow-btn {{ $aSeguir ? 'studio-follow-btn-active' : '' }} w-100">
                                {{ $aSeguir ? '🔔 A Seguir' : 'Seguir' }}
                            </button>
                        </form>
                    @endauth
                    @auth
                        @if(Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                            <a href="{{ route('estudios.edit', $estudio->id) }}" class="btn btn-warning btn-sm w-100">Editar</a>
                            <form action="{{ route('estudios.destroy', $estudio->id) }}" method="POST" class="w-100"
                                onsubmit="return confirm('Tem a certeza? Isto apaga também os jogos deste estúdio.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm w-100">Apagar</button>
                            </form>
                        @endif
                    @endauth
                </div>
            </div>
        @empty
            <p class="card-meta">Nenhum estúdio encontrado.</p>
        @endforelse
    </div>

    <div class="pagination-wrap">
        {{ $estudios->links('pagination::bootstrap-5') }}
    </div>

    @push('scripts')
        @vite(['resources/js/react/estudios-gallery.jsx'])
    @endpush
@endsection
