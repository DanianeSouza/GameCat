@extends('layouts.dashboard')

@section('title', 'Novo Estúdio')

@section('content')
    <div class="mx-auto max-w-3xl animate-fade-in space-y-6">
        <a href="{{ route('estudios.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar aos Estúdios
        </a>

        <div>
            <h1 class="page-title">Novo <span class="text-violet">Estúdio</span></h1>
            <p class="page-subtitle">Adiciona um estúdio ao diretório. Depois podes associar-lhe jogos.</p>
        </div>

        <form method="POST" action="{{ route('estudios.store') }}" enctype="multipart/form-data"
            class="glass-card space-y-8 rounded-2xl p-6 md:p-8">
            @csrf

            @include('estudios.partials.form')

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('estudios.index') }}" class="btn-ghost">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar Estúdio</button>
            </div>
        </form>
    </div>
@endsection
