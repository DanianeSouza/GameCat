@extends('layouts.dashboard')

@section('title', $editora->nome)

@section('content')
    <div class="animate-fade-in space-y-6">
        <a href="{{ route('editoras.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Todas as editoras
        </a>

        <header class="page-header">
            @include('partials.fundo-capas', ['capas' => $jogos->pluck('capa')->take(8)->all()])
            <div class="relative">
                <p class="text-xs font-semibold tracking-wider text-primary uppercase">Editora</p>
                <h1 class="page-title mt-1">{{ $editora->nome }}</h1>
                <p class="page-subtitle">{{ $jogos->total() }} {{ $jogos->total() == 1 ? 'jogo' : 'jogos' }} no catálogo</p>
            </div>
            @can('gerir-catalogo')
                <a href="{{ route('editoras.edit', $editora->id) }}" class="btn-secondary relative shrink-0">
                    <i data-lucide="square-pen" class="h-4 w-4"></i> Editar editora
                </a>
            @endcan
        </header>

        <h2 class="sr-only">Jogos</h2>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse ($jogos as $jogo)
                @include('partials.cartao-capa', ['jogo' => $jogo, 'i' => $loop->index % 4, 'classes' => 'h-full'])
            @empty
                <p class="empty-state sm:col-span-2 lg:col-span-3 xl:col-span-4">Esta editora ainda não tem jogos no catálogo.</p>
            @endforelse
        </div>

        {{ $jogos->links('pagination::catalogo') }}
    </div>
@endsection
