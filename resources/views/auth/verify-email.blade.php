@extends('layouts.auth')

@section('title', 'Verificar email')
@section('heading', 'Verifica o teu email')
@section('subheading', 'Confirma o teu email para continuares.')

@section('content')
    {{-- Quando o link do email é aberto (noutro separador, browser ou no
         telemóvel), esta página passa sozinha para a conta (separadores.js) --}}
    <div data-aguarda-verificacao data-estado="{{ route('email.estado') }}" data-destino="{{ route('dashboard') }}" hidden></div>

    <div class="mb-6 flex items-start gap-3">
        <span class="rounded-xl bg-primary/10 p-2.5">
            <i data-lucide="mail" class="h-5 w-5 text-primary"></i>
        </span>
        <p class="text-sm text-muted-foreground">
            Enviámos um link de confirmação para o teu email. Clica nele para ativares a tua conta; esta página atualiza-se sozinha.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <p class="mb-4 rounded-xl border border-primary/20 bg-primary/10 p-3 text-sm font-medium text-primary" role="status">
            Enviámos um novo link de confirmação para o teu email.
        </p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
        @csrf
        <button type="submit" class="btn-primary w-full py-2.5">Reenviar email de confirmação</button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn-secondary w-full py-2.5">
            <i data-lucide="log-out" class="h-4 w-4"></i> Sair
        </button>
    </form>
@endsection
