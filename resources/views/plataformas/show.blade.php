@extends('layouts.dashboard')

@section('title', $nome)

{{-- Jogos de uma família de plataformas, com filtro rápido por plataforma concreta --}}
@section('content')
    <div class="space-y-6">
        <a href="{{ route('plataformas.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Todas as plataformas
        </a>

        <header class="page-header">
            @include('partials.animacao', [
                'nome' => 'orbitas',
                'classes' => 'absolute inset-y-0 right-0 hidden w-3/5 md:block [mask-image:linear-gradient(to_left,black_55%,transparent)]',
            ])
            <div class="relative z-10">
                <h1 class="page-title flex items-center gap-3">
                    <i data-lucide="{{ $icone }}" class="h-9 w-9 text-primary"></i> {{ $nome }}
                </h1>
                <p class="page-subtitle">{{ $jogos->total() }} {{ $jogos->total() == 1 ? 'jogo' : 'jogos' }}</p>
            </div>
            <div class="relative z-10 flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-center">
                {{-- Pesquisa só nos jogos desta família (e da plataforma escolhida, se houver) --}}
                <form action="{{ route('plataformas.show', $familia) }}" method="get" class="field-search w-full sm:w-72" role="search">
                    <i data-lucide="search"></i>
                    <label for="pesquisa-familia" class="sr-only">Pesquisar jogos de {{ $nome }}</label>
                    <input id="pesquisa-familia" type="search" name="search" value="{{ request('search') }}"
                        placeholder="Pesquisar" class="field-input" minlength="2" autocomplete="off"
                        data-sugestoes="jogos" data-sugestoes-familia="{{ $familia }}" title="Escreve pelo menos 2 letras">
                    @if (request('plataforma'))
                        <input type="hidden" name="plataforma" value="{{ request('plataforma') }}">
                    @endif
                </form>
                <a href="{{ route('jogos.index', ['familia' => $familia]) }}" class="btn-secondary h-10 shrink-0 py-0">
                    <i data-lucide="funnel" class="h-4 w-4"></i> Filtrar no catálogo
                </a>
            </div>
        </header>

        {{-- Plataformas da família (ex.: PS5, PS4): escolher uma filtra a grelha --}}
        @if ($plataformas->count() > 1)
            <nav aria-label="Plataformas de {{ $nome }}" class="flex flex-wrap gap-2">
                <a href="{{ route('plataformas.show', $familia) }}" @class(['chip px-3 py-1.5', 'border-primary text-primary' => ! request('plataforma')])
                    @if (! request('plataforma')) aria-current="page" @endif>Todas</a>
                @foreach ($plataformas as $plataforma)
                    <a href="{{ route('plataformas.show', [$familia, 'plataforma' => $plataforma->slug]) }}"
                        @class(['chip px-3 py-1.5', 'border-primary text-primary' => request('plataforma') === $plataforma->slug])
                        @if (request('plataforma') === $plataforma->slug) aria-current="page" @endif>
                        {{ $plataforma->nome }} <span class="text-muted-foreground tabular-nums">{{ $plataforma->total }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        <h2 class="sr-only">Jogos</h2>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" data-lista-continua="jogos">
            @forelse ($jogos as $jogo)
                @include('partials.cartao-capa', ['jogo' => $jogo, 'i' => $loop->index % 4, 'classes' => 'h-full'])
            @empty
                <p class="empty-state sm:col-span-2 lg:col-span-3 xl:col-span-4">
                    <i data-lucide="search-x" class="h-6 w-6"></i>
                    {{ request('search') ? 'Nenhum jogo de '.$nome.' com esse nome.' : 'Ainda não há jogos para '.$nome.'.' }}
                </p>
            @endforelse
        </div>

        {{ $jogos->links('pagination::continuo') }}
    </div>
@endsection
