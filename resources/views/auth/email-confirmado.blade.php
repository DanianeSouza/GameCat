{{--
    Aberta pelo link do email de confirmação, quase sempre num separador
    novo. resources/js/separadores.js avisa o separador que ficou em
    "Verifica o teu email": se ele existir, passa para a conta e este tenta
    fechar-se; se não existir, este segue para a conta.
--}}
@extends('layouts.auth')

@section('title', 'Email confirmado')
@section('heading', 'Email confirmado')
@section('subheading', 'A tua conta está ativa.')

@section('content')
    <div data-email-confirmado data-destino="{{ $destino }}" class="space-y-5">
        <div class="flex items-start gap-3">
            <span class="rounded-xl bg-primary/10 p-2.5">
                <i data-lucide="mail-check" class="h-5 w-5 text-primary"></i>
            </span>
            <p class="text-sm text-muted-foreground" data-texto-a-abrir>A abrir a tua conta…</p>
        </div>

        {{-- Aparece quando a conta já abriu no outro separador e o browser não deixou fechar este --}}
        <p data-outro-separador hidden role="status"
            class="rounded-xl border border-primary/20 bg-primary/10 p-3 text-sm font-medium text-primary">
            A tua conta já abriu no separador onde estavas. Podes fechar este.
        </p>

        <a href="{{ $destino }}" class="btn-primary w-full py-2.5">Continuar aqui</a>
    </div>
@endsection
