@extends('layouts.dashboard')

@section('content')
    @php
        $paletaCores = ['5dd45d', '4da6ff', 'ffb347', 'ff6b6b', 'c084fc'];
    @endphp

    <div class="page-toolbar page-toolbar-heading">
        <div>
            <h1 class="page-title-cyan">Jogos</h1>
            <p class="page-subtitle">Todos os jogos do catálogo Xbox</p>
        </div>
        @auth
            @if(Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                <a href="{{ route('admin.jogos.export') }}" class="btn btn-outline-light">Exportar CSV</a>
            @endif
        @endauth
    </div>

    <div class="page-toolbar">
        <form action="{{ route('jogos.index') }}" method="get" class="filtros-jogos">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Pesquisar jogo..."
                class="form-control" minlength="3" title="Escreve pelo menos 3 letras para pesquisar">

            <select name="estudio_id" class="form-control">
                <option value="">Todos os estúdios</option>
                @foreach($estudiosFiltro as $estudioFiltro)
                    @continue(!is_object($estudioFiltro))
                    <option value="{{ $estudioFiltro->id }}" {{ request('estudio_id') == $estudioFiltro->id ? 'selected' : '' }}>
                        {{ $estudioFiltro->nome }}
                    </option>
                @endforeach
            </select>

            <select name="genero" class="form-control">
                <option value="">Todos os géneros</option>
                @foreach($generos as $generoOpcao)
                    <option value="{{ $generoOpcao }}" {{ request('genero') == $generoOpcao ? 'selected' : '' }}>{{ $generoOpcao }}</option>
                @endforeach
            </select>

            <select name="plataforma" class="form-control">
                <option value="">Todas as plataformas</option>
                <option value="Xbox One" {{ request('plataforma') == 'Xbox One' ? 'selected' : '' }}>Xbox One</option>
                <option value="Xbox Series S/X" {{ request('plataforma') == 'Xbox Series S/X' ? 'selected' : '' }}>Xbox Series S/X</option>
            </select>

            <select name="pegi" class="form-control">
                <option value="">Todos os PEGI</option>
                @foreach($pegis as $pegiOpcao)
                    <option value="{{ $pegiOpcao }}" {{ request('pegi') == $pegiOpcao ? 'selected' : '' }}>PEGI {{ $pegiOpcao }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-info">Filtrar</button>
            @if(request('search') || request('genero') || request('plataforma') || request('pegi') || request('estudio_id'))
                <a href="{{ route('jogos.index') }}" class="btn btn-outline-light">Limpar filtros</a>
            @endif
        </form>
    </div>

    @php
        $galeriaJogos = $jogos->take(10)->map(function ($jogo) use ($paletaCores) {
            $cor = $paletaCores[$jogo->id % count($paletaCores)];
            return [
                'image' => [
                    'src' => $jogo->capa
                        ? asset('storage/' . $jogo->capa)
                        : 'https://placehold.co/500x340/12181a/' . $cor . '?text=' . urlencode($jogo->nome),
                    'alt' => $jogo->nome,
                ],
                'offsetY' => 0,
            ];
        })->values();
    @endphp

    @if($galeriaJogos->count())
        <div class="jogos-gallery-wrap">
            <div id="jogos-gallery-root"></div>
        </div>
        <script>window.__JOGOS_GALLERY_IMAGES = @json($galeriaJogos);</script>
    @endif

    {{-- Form "vazio": as checkboxes de comparação (dentro da tabela) e o botão
         (fora da tabela) associam-se a este form pelo atributo "form", sem
         precisar de aninhar um <form> dentro da tabela. --}}
    <form id="comparador-form" action="{{ route('jogos.comparar') }}" method="get"></form>

    <div class="table-card">
        <table class="table">
            <thead>
                <tr>
                    <th></th>
                    <th>Jogo</th>
                    <th>Estúdio</th>
                    <th>Data</th>
                    <th>Género</th>
                    <th>PEGI</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jogos as $jogo)
                    @php $corJogo = $paletaCores[$jogo->id % count($paletaCores)]; @endphp
                    <tr>
                        <td>
                            <input type="checkbox" name="ids[]" value="{{ $jogo->id }}" form="comparador-form"
                                class="form-check-input" title="Selecionar para comparar">
                        </td>
                        <td>
                            <a href="{{ route('jogos.show', $jogo->id) }}" class="table-game-link">
                                <span class="icon-frame icon-frame-xs">
                                    <img src="{{ $jogo->capa ? asset('storage/' . $jogo->capa) : 'https://placehold.co/200x200/12181a/' . $corJogo . '?text=' . urlencode($jogo->nome) }}"
                                        alt="{{ $jogo->nome }}">
                                </span>
                                {{ $jogo->nome }}
                            </a>
                        </td>
                        <td>{{ $jogo->estudio_nome }}</td>
                        <td>{{ $jogo->data_lancamento }}</td>
                        <td>{{ $jogo->genero ?: '—' }}</td>
                        <td>
                            @if($jogo->pegi)
                                <span class="pegi-badge">{{ $jogo->pegi }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <div class="table-actions">
                                @auth
                                    <a href="{{ route('jogos.edit', $jogo->id) }}">Editar</a>
                                    @if(Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                                        <form action="{{ route('jogos.destroy', $jogo->id) }}" method="POST"
                                            onsubmit="return confirm('Tem a certeza?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-link-danger">Apagar</button>
                                        </form>
                                    @endif
                                @endauth
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="card-meta">Ainda não há jogos registados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="table-toolbar-bottom">
        <button type="submit" form="comparador-form" class="btn btn-info">Comparar Selecionados</button>
    </div>

    <div class="pagination-wrap">
        {{ $jogos->links('pagination::bootstrap-5') }}
    </div>

    @push('scripts')
        @vite(['resources/js/react/jogos-gallery.jsx'])
    @endpush
@endsection
