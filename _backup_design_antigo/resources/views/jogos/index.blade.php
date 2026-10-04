@extends('layouts.dashboard')

@section('content')
    @php
        $paletaCores = ['5dd45d', '4da6ff', 'ffb347', 'ff6b6b', 'c084fc'];
        $cor = $paletaCores[$estudio->id % count($paletaCores)];
    @endphp

    <div class="page-toolbar page-toolbar-heading">
        <div class="page-heading-with-icon">
            <span class="icon-frame icon-frame-sm">
                <img src="{{ $estudio->logo ? asset('storage/' . $estudio->logo) : 'https://placehold.co/200x200/12181a/' . $cor . '?text=' . urlencode($estudio->nome) }}"
                    alt="{{ $estudio->nome }}">
            </span>
            <div>
                <h1>{{ $estudio->nome }}</h1>
                <p class="page-subtitle page-subtitle-accent">{{ $jogos->count() }} Jogos Ativos</p>
            </div>
        </div>

        @auth
            @if(Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                <a href="{{ route('jogos.create', ['estudio_id' => $estudio->id]) }}" class="btn btn-primary">+ Novo Jogo</a>
            @endif
        @endauth
    </div>

    <div class="table-card">
        <table class="table">
            <thead>
                <tr>
                    <th>Jogo</th>
                    <th>Data</th>
                    <th>Género</th>
                    <th>PEGI</th>
                    @auth
                        <th>Ações</th>
                    @endauth
                </tr>
            </thead>
            <tbody>
                @forelse($jogos as $jogo)
                    @php $corJogo = $paletaCores[$jogo->id % count($paletaCores)]; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('jogos.show', $jogo->id) }}" class="table-game-link">
                                <span class="icon-frame icon-frame-xs">
                                    <img src="{{ $jogo->capa ? asset('storage/' . $jogo->capa) : 'https://placehold.co/200x200/12181a/' . $corJogo . '?text=' . urlencode($jogo->nome) }}"
                                        alt="{{ $jogo->nome }}">
                                </span>
                                {{ $jogo->nome }}
                            </a>
                        </td>
                        <td>{{ $jogo->data_lancamento }}</td>
                        <td>{{ $jogo->genero ?: '—' }}</td>
                        <td>
                            @if($jogo->pegi)
                                <span class="pegi-badge">{{ $jogo->pegi }}</span>
                            @else
                                —
                            @endif
                        </td>
                        @auth
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('jogos.edit', $jogo->id) }}">Editar</a>
                                    @if(Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                                        <form action="{{ route('jogos.destroy', $jogo->id) }}" method="POST"
                                            onsubmit="return confirm('Tem a certeza?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-link-danger">Apagar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        @endauth
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->check() ? 5 : 4 }}" class="card-meta">Este estúdio ainda não tem jogos.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
