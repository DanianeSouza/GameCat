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
            <div class="relative">
                <h1 class="page-title flex items-center gap-3">
                    <i data-lucide="{{ $icone }}" class="h-9 w-9 text-primary"></i> {{ $nome }}
                </h1>
                <p class="page-subtitle">{{ $jogos->total() }} {{ $jogos->total() == 1 ? 'jogo' : 'jogos' }}</p>
            </div>
            <a href="{{ route('jogos.index', ['familia' => $familia]) }}" class="btn-secondary relative self-start bg-black/30 backdrop-blur-md md:self-auto">
                <i data-lucide="funnel" class="h-4 w-4"></i> Filtrar no catálogo
            </a>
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
                    Ainda não há jogos para {{ $nome }}.
                </p>
            @endforelse
        </div>

        {{ $jogos->links('pagination::continuo') }}
    </div>
@endsection
