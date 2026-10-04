{{--
    Mostrado depois de um registo com um email que já tinha conta (ver
    App\Http\Middleware\RegistoNeutro). O texto é o mesmo de uma conta nova
    ("Enviámos um link..."), para o ecrã não revelar quem está registado.
--}}
@extends('layouts.auth')

@section('title', 'Verificar email')
@section('heading', 'Verifica o teu email')
@section('subheading', 'Confirma o teu email para continuares.')

@section('content')
    <div class="mb-6 flex items-start gap-3">
        <span class="rounded-xl bg-primary/10 p-2.5">
            <i data-lucide="mail" class="h-5 w-5 text-primary"></i>
        </span>
        <p class="text-sm text-muted-foreground">
            Enviámos um link de confirmação para o teu email. Clica nele para ativares a tua conta.
        </p>
    </div>

    <p class="mb-4 text-sm text-muted-foreground">Não recebeste nada? Vê a pasta de spam, ou entra se já tinhas conta.</p>

    <a href="{{ route('login') }}" class="btn-primary w-full py-2.5">Entrar</a>
@endsection
