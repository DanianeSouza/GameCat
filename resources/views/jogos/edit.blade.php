@extends('layouts.dashboard')

@section('title', 'Editar ' . $jogo->nome)

@section('content')
    <div class="mx-auto max-w-4xl animate-fade-in space-y-6">
        <a href="{{ route('jogos.show', $jogo->id) }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar ao jogo
        </a>

        <div>
            <h1 class="page-title">Editar <span class="text-cyan">Jogo</span></h1>
            <p class="page-subtitle">{{ $jogo->nome }}</p>
        </div>

        <form method="POST" action="{{ route('jogos.update', $jogo->id) }}" enctype="multipart/form-data"
            class="glass-card space-y-8 rounded-2xl p-6 md:p-8"
            data-confirmar-envio="Confirmas as alterações a este jogo?">
            @csrf
            @method('PUT')

            @include('jogos.partials.form', ['jogo' => $jogo])

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('jogos.porEstudio', $jogo->estudio_id) }}" class="btn-ghost">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar Alterações</button>
            </div>
        </form>
    </div>
@endsection
