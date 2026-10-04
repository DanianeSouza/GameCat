@extends('layouts.dashboard')

@section('title', 'Editar ' . $editora->nome)

@section('content')
    <div class="mx-auto max-w-2xl animate-fade-in space-y-6">
        <a href="{{ route('editoras.show', $editora->id) }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar à editora
        </a>

        <div>
            <h1 class="page-title">Editar <span class="text-gradient">editora</span></h1>
            <p class="page-subtitle">{{ $editora->nome }}</p>
        </div>

        <form method="POST" action="{{ route('editoras.update', $editora->id) }}" class="glass-card space-y-8 rounded-2xl p-6 md:p-8">
            @csrf
            @method('PUT')

            @include('editoras.partials.form', ['editora' => $editora])

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('editoras.show', $editora->id) }}" class="btn-ghost">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar alterações</button>
            </div>
        </form>

        {{-- Zona de perigo: apagar a editora (os jogos ficam) --}}
        <form method="POST" action="{{ route('editoras.destroy', $editora->id) }}"
            class="flex flex-col gap-3 rounded-2xl border border-danger/30 bg-danger/5 p-6 sm:flex-row sm:items-center sm:justify-between"
            data-confirmar-envio="Apagar a editora {{ $editora->nome }}? Os jogos não são apagados.">
            @csrf
            @method('DELETE')
            <div>
                <p class="font-bold text-foreground">Apagar editora</p>
                <p class="text-sm text-muted-foreground">Os jogos continuam no catálogo, só deixam de estar ligados a ela.</p>
            </div>
            <button type="submit" class="btn-danger shrink-0"><i data-lucide="trash" class="h-4 w-4"></i> Apagar</button>
        </form>
    </div>
@endsection
