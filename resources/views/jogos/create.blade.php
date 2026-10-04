@extends('layouts.dashboard')

@section('title', 'Adicionar Jogo')

@section('content')
    <div class="mx-auto max-w-4xl animate-fade-in space-y-6">
        <a href="{{ $estudioSelecionado ? route('jogos.porEstudio', $estudioSelecionado) : route('jogos.index') }}"
            class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar
        </a>

        <div>
            <h1 class="page-title">Adicionar <span class="text-cyan">Jogo</span></h1>
            <p class="page-subtitle">Quem segue o estúdio recebe um email a avisar do novo jogo.</p>
        </div>

        <form method="POST" action="{{ route('jogos.store') }}" enctype="multipart/form-data"
            class="glass-card space-y-8 rounded-2xl p-6 md:p-8">
            @csrf

            @include('jogos.partials.form')

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('estudios.index') }}" class="btn-ghost">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar Jogo</button>
            </div>
        </form>
    </div>
@endsection
