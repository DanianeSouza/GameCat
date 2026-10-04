@extends('layouts.auth')

@section('title', 'Confirmar nova password')
@section('heading', 'Confirmar nova password')
@section('subheading', 'Último passo para trocar a password da tua conta.')

{{--
    Aberta pelo link do email (ProfileController::mostrarConfirmacaoPassword).
    A troca só acontece ao carregar no botão (POST): abrir o link não basta.
--}}
@section('content')
    <div class="mb-6 flex items-start gap-3">
        <span class="rounded-xl bg-primary/10 p-2.5">
            <i data-lucide="key-round" class="h-5 w-5 text-primary"></i>
        </span>
        <p class="text-sm text-muted-foreground">
            Pediste para mudar a password no teu perfil. Carrega no botão para a nova password passar a valer.
            As sessões abertas noutros dispositivos vão ser terminadas.
        </p>
    </div>

    <form method="POST" action="{{ route('password.alterar.aplicar', $codigo) }}" class="mb-3">
        @csrf
        <button type="submit" class="btn-primary w-full py-2.5">Confirmar nova password</button>
    </form>

    <p class="text-center text-sm text-muted-foreground">
        Não foste tu? Ignora este pedido: a password antiga continua a valer.
        <a href="{{ route('login') }}" class="link">Voltar ao login</a>
    </p>
@endsection
