@extends('layouts.dashboard')

@section('title', 'Nova editora')

@section('content')
    <div class="mx-auto max-w-2xl animate-fade-in space-y-6">
        <a href="{{ route('editoras.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar às editoras
        </a>

        <div>
            <h1 class="page-title">Nova <span class="text-gradient">editora</span></h1>
            <p class="page-subtitle">Quem publica e distribui os jogos.</p>
        </div>

        <form method="POST" action="{{ route('editoras.store') }}" class="glass-card space-y-8 rounded-2xl p-6 md:p-8">
            @csrf

            @include('editoras.partials.form')

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('editoras.index') }}" class="btn-ghost">Cancelar</a>
                <button type="submit" class="btn-primary">Criar editora</button>
            </div>
        </form>
    </div>
@endsection
