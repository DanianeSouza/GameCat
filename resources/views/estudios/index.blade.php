@extends('layouts.dashboard')

@section('title', 'Estúdios')

@section('content')
    @php
        $ehAdmin = auth()->user()?->can('gerir-catalogo') ?? false;
    @endphp

    <div class="animate-fade-in space-y-6">
        <div class="page-header md:min-h-[15rem]">
            {{-- Globo de pontos e letras (Originkit Globe Study): estúdios de todo o mundo --}}
            @include('partials.animacao', [
                'nome' => 'globo',
                'classes' => 'absolute inset-y-0 right-0 hidden w-1/2 md:block [mask-image:linear-gradient(to_left,black_60%,transparent)]',
                'props' => [
                    'background' => 'transparent',
                    'baseColor' => '#FF8BE6',
                    'phrase' => 'gamecatestudiosdetodoomundo',
                    'density' => 70,
                    'glyphSize' => 110,
                    'speed' => 60,
                    'hover' => 0,
                    'globe' => ['radius' => 170],
                    'pointer' => ['light' => 180, 'zoom' => 100, 'pins' => 0],
                ],
            ])

            <div class="relative z-10">
                <h1 class="page-title text-3xl md:text-3xl">Diretório de <span class="text-violet">Estúdios</span></h1>
                <p class="page-subtitle">Descobre e acompanha os criadores por trás dos teus jogos favoritos.</p>
            </div>

            <div class="relative z-10 flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-center">
                <form action="{{ route('estudios.index') }}" method="get" class="field-search w-full sm:w-72" role="search">
                    <i data-lucide="search"></i>
                    <label for="pesquisa-estudios" class="sr-only">Pesquisar estúdios</label>
                    <input id="pesquisa-estudios" type="search" name="search" value="{{ request('search') }}"
                        placeholder="Pesquisar (min. 3 letras)..." class="field-input focus:border-violet focus:ring-violet/50"
                        minlength="3" title="Escreve pelo menos 3 letras para pesquisar">
                </form>
                @if ($ehAdmin)
                    <a href="{{ route('estudios.create') }}" class="btn-primary h-10 py-0">
                        <i data-lucide="plus" class="h-4 w-4"></i> Novo Estúdio
                    </a>
                @endif
            </div>
        </div>

        @if (request('search') && strlen(trim(request('search'))) >= 3)
            <p class="flex items-center gap-2 text-sm text-muted-foreground">
                Resultados para <strong class="text-foreground">"{{ request('search') }}"</strong>
                <a href="{{ route('estudios.index') }}" class="link-muted">
                    <i data-lucide="x" class="h-3.5 w-3.5"></i> Limpar
                </a>
            </p>
        @endif

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($estudios as $estudio)
                @php $aSeguir = $seguidos->contains($estudio->id); @endphp
                <article data-revelar style="--i: {{ $loop->index % 3 }}"
                    class="cartao-jogo group relative flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-card-solid">
                    {{-- Capas dos jogos do estúdio, em mosaico --}}
                    @include('partials.mosaico-capas', ['capas' => $estudio->capas, 'classes' => 'h-40'])

                    <a href="{{ route('jogos.porEstudio', $estudio->id) }}" class="relative -mt-10 flex-1 rounded-xl px-6">
                        @include('partials.avatar', [
                            'nome' => $estudio->nome,
                            'id' => $estudio->id,
                            'foto' => $estudio->logo,
                            'forma' => 'quadrado',
                            'classes' => 'mb-4 h-14 w-14 text-xl shadow-xl ring-4 ring-card-solid',
                        ])
                        <h2 class="font-display text-xl font-bold text-balance group-hover:text-primary">{{ $estudio->nome }}</h2>
                        @if ($estudio->localizacao)
                            <p class="mt-1 flex items-center gap-1.5 text-sm text-muted-foreground">
                                <i data-lucide="map-pin" class="h-3.5 w-3.5"></i> {{ $estudio->localizacao }}
                            </p>
                        @endif
                        <div class="mt-4 flex gap-2">
                            <span class="chip">{{ $estudio->jogos_count }} {{ $estudio->jogos_count == 1 ? 'jogo' : 'jogos' }}</span>
                        </div>
                    </a>

                    <div class="relative z-10 mx-6 mt-6 mb-6 flex flex-col gap-2 border-t border-border pt-4">
                        @auth
                            <form action="{{ route('estudios.seguir', $estudio->id) }}" method="POST">
                                @csrf
                                @if ($aSeguir)
                                    <button type="submit"
                                        class="group/btn flex w-full items-center justify-center gap-2 rounded-xl border border-primary/20 bg-primary/10 py-2 text-sm font-bold text-primary transition-colors hover:border-danger/30 hover:bg-danger/10 hover:text-danger">
                                        <i data-lucide="bell" class="h-4 w-4"></i>
                                        <span class="group-hover/btn:hidden">A Seguir</span>
                                        <span class="hidden group-hover/btn:inline">Deixar de Seguir</span>
                                    </button>
                                @else
                                    <button type="submit"
                                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-border bg-secondary py-2 text-sm font-bold text-foreground transition-colors hover:border-violet hover:bg-violet hover:text-background">
                                        Seguir
                                    </button>
                                @endif
                            </form>
                        @else
                            <a href="{{ route('jogos.porEstudio', $estudio->id) }}" class="btn-secondary w-full py-2">Ver jogos</a>
                        @endauth

                        @if ($ehAdmin)
                            <div class="flex items-center justify-between gap-2 pt-1">
                                <a href="{{ route('estudios.edit', $estudio->id) }}" class="link-muted">
                                    <i data-lucide="square-pen" class="h-3.5 w-3.5"></i> Editar
                                </a>
                                <form action="{{ route('estudios.destroy', $estudio->id) }}" method="POST"
                                    data-confirmar-envio="Tem a certeza? Isto apaga também os jogos deste estúdio.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="link-danger">
                                        <i data-lucide="trash" class="h-3.5 w-3.5"></i> Apagar
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state sm:col-span-2 lg:col-span-3">
                    <i data-lucide="building" class="h-6 w-6"></i>
                    Nenhum estúdio encontrado.
                </div>
            @endforelse
        </div>

        {{ $estudios->links('pagination::catalogo') }}
    </div>
@endsection
