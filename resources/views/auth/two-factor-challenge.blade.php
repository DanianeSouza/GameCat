@extends('layouts.auth')

@section('title', 'Verificação em dois fatores')
@section('heading', 'Verificação em dois fatores')
@section('subheading', 'Introduz o código da tua aplicação de autenticação.')

@section('content')
    <div id="bloco-codigo" @if ($errors->has('recovery_code')) hidden @endif>
        <p class="mb-4 text-sm text-muted-foreground">Introduz o código de 6 dígitos gerado pela tua aplicação de autenticação.</p>
        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="field-label">Código</label>
                <input id="code" type="text" name="code" class="field-input text-center font-mono text-lg tracking-[0.4em]"
                    inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus
                    @error('code') aria-invalid="true" aria-describedby="erro-code" @enderror>
                @include('partials.erro', ['campo' => 'code'])
            </div>

            <button type="submit" class="btn-primary w-full py-2.5">Verificar</button>
        </form>
        <p class="mt-4 text-center text-sm text-muted-foreground">
            Não tens acesso à aplicação?
            <button type="button" class="link"
                data-mostrar-bloco="bloco-recuperacao" data-esconder-bloco="bloco-codigo" data-focar="recovery_code">
                Usa um código de recuperação
            </button>
        </p>
    </div>

    <div id="bloco-recuperacao" @unless ($errors->has('recovery_code')) hidden @endunless>
        <p class="mb-4 text-sm text-muted-foreground">Introduz um dos códigos de recuperação que guardaste ao ativar o 2FA.</p>
        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="recovery_code" class="field-label">Código de recuperação</label>
                <input id="recovery_code" type="text" name="recovery_code" class="field-input font-mono" autocomplete="off"
                    @error('recovery_code') aria-invalid="true" aria-describedby="erro-recovery_code" @enderror>
                @include('partials.erro', ['campo' => 'recovery_code'])
            </div>

            <button type="submit" class="btn-primary w-full py-2.5">Verificar</button>
        </form>
        <p class="mt-4 text-center text-sm text-muted-foreground">
            <button type="button" class="link"
                data-mostrar-bloco="bloco-codigo" data-esconder-bloco="bloco-recuperacao" data-focar="code">
                Usar o código da aplicação em vez disso
            </button>
        </p>
    </div>
@endsection
