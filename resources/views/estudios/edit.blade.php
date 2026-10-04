@extends('layouts.dashboard')

@section('title', 'Editar ' . $estudio->nome)

@section('content')
    <div class="mx-auto max-w-3xl animate-fade-in space-y-6">
        <a href="{{ route('estudios.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar aos Estúdios
        </a>

        <div>
            <h1 class="page-title">Editar <span class="text-violet">Estúdio</span></h1>
            <p class="page-subtitle">{{ $estudio->nome }}</p>
        </div>

        <form method="POST" action="{{ route('estudios.update', $estudio->id) }}" enctype="multipart/form-data"
            class="glass-card space-y-8 rounded-2xl p-6 md:p-8"
            data-confirmar-envio="Confirmas as alterações a este estúdio?">
            @csrf
            @method('PUT')

            @include('estudios.partials.form', ['estudio' => $estudio])

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('estudios.index') }}" class="btn-ghost">Cancelar</a>
                <button type="submit" class="btn-primary">Guardar Alterações</button>
            </div>
        </form>
    </div>
@endsection
