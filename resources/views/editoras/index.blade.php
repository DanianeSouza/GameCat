@extends('layouts.dashboard')

@section('title', 'Editoras')

{{-- Editoras: quem publica os jogos (o estúdio é quem os desenvolve) --}}
@section('content')
    <div class="space-y-6">
        <header class="page-header">
            @include('partials.fundo-capas')
            <div class="relative z-10">
                <h1 class="page-title">Editoras de <span class="texto-destaque">jogos</span></h1>
                <p class="page-subtitle">Quem publica os jogos. O estúdio desenvolve; a editora financia, distribui e vende.</p>
            </div>
            <div class="relative z-10 flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-center">
                <form action="{{ route('editoras.index') }}" method="get" class="field-search relative w-full sm:w-72" role="search">
                    <i data-lucide="search"></i>
                    <label for="pesquisa-editoras" class="sr-only">Pesquisar editoras</label>
                    <input id="pesquisa-editoras" type="search" name="search" value="{{ request('search') }}"
                        placeholder="Pesquisar" class="field-input" minlength="2" autocomplete="off" data-sugestoes="editoras">
                </form>
                @can('gerir-catalogo')
                    <a href="{{ route('editoras.create') }}" class="btn-primary h-10 shrink-0 py-0">
                        <i data-lucide="plus" class="h-4 w-4"></i> Nova editora
                    </a>
                @endcan
            </div>
        </header>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4" data-lista-continua="editoras">
            @forelse ($editoras as $editora)
                <a href="{{ route('editoras.show', $editora->id) }}"
                    class="cartao-jogo group flex flex-col overflow-hidden rounded-2xl border border-border bg-card-solid">
                    @include('partials.mosaico-capas', ['capas' => $editora->capas, 'classes' => 'h-28'])
                    <span class="relative -mt-4 px-4 pb-4">
                        <span class="block truncate font-display text-lg font-bold text-foreground group-hover:text-primary">{{ $editora->nome }}</span>
                        <span class="block text-xs text-muted-foreground">{{ $editora->jogos_count }} {{ $editora->jogos_count == 1 ? 'jogo' : 'jogos' }}</span>
                    </span>
                </a>
            @empty
                <p class="empty-state sm:col-span-2 lg:col-span-4">
                    <i data-lucide="building" class="h-6 w-6"></i>
                    {{ request('search') ? 'Nenhuma editora encontrada.' : 'Ainda não há editoras. Aparecem depois de importar o catálogo da RAWG.' }}
                </p>
            @endforelse
        </div>

        {{ $editoras->links('pagination::continuo') }}
    </div>
@endsection
