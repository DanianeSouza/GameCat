@extends('layouts.dashboard')

@section('content')
    @php
        $paletaCores = ['5dd45d', '4da6ff', 'ffb347', 'ff6b6b', 'c084fc'];
    @endphp

    <div class="page-toolbar page-toolbar-heading">
        <div>
            <h1>Comparar Jogos</h1>
            <p class="page-subtitle">Comparação lado a lado dos jogos selecionados</p>
        </div>
        <a href="{{ route('jogos.index') }}" class="btn btn-outline-light">Voltar à lista</a>
    </div>

    @if($jogosComparar->count() < 2)
        <div class="dashboard-panel">
            <p class="card-meta">
                Seleciona pelo menos 2 jogos na <a href="{{ route('jogos.index') }}">lista de jogos</a> (usando as
                checkboxes) e clica em "Comparar Selecionados".
            </p>
        </div>
    @else
        <div class="table-card">
            <table class="table">
                <thead>
                    <tr>
                        <th>&nbsp;</th>
                        @foreach($jogosComparar as $jogo)
                            @php $corJogo = $paletaCores[$jogo->id % count($paletaCores)]; @endphp
                            <th>
                                <a href="{{ route('jogos.show', $jogo->id) }}" class="table-game-link">
                                    <span class="icon-frame icon-frame-xs">
                                        <img src="{{ $jogo->capa ? asset('storage/' . $jogo->capa) : 'https://placehold.co/200x200/12181a/' . $corJogo . '?text=' . urlencode($jogo->nome) }}"
                                            alt="{{ $jogo->nome }}">
                                    </span>
                                    {{ $jogo->nome }}
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Estúdio</strong></td>
                        @foreach($jogosComparar as $jogo)
                            <td>{{ $jogo->estudio_nome }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>Data de Lançamento</strong></td>
                        @foreach($jogosComparar as $jogo)
                            <td>{{ $jogo->data_lancamento }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>Género</strong></td>
                        @foreach($jogosComparar as $jogo)
                            <td>{{ $jogo->genero ?: '—' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>Plataforma</strong></td>
                        @foreach($jogosComparar as $jogo)
                            <td>{{ $jogo->plataforma ?: '—' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>PEGI</strong></td>
                        @foreach($jogosComparar as $jogo)
                            <td>
                                @if($jogo->pegi)
                                    <span class="pegi-badge">{{ $jogo->pegi }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <td><strong>Média de Reviews</strong></td>
                        @foreach($jogosComparar as $jogo)
                            <td>{{ $jogo->mediaRating ? round($jogo->mediaRating, 1) . ' / 5' : 'Sem reviews' }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
@endsection
