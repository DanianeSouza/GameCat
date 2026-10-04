@extends('layouts.auth')

@section('title', 'Criar Conta')
@section('heading', 'Criar Conta')
@section('subheading', 'Junta-te à rede e avalia os teus jogos.')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        {{-- Proteção contra bots (ver ProtecaoFormulariosPublicos): campo-armadilha
             escondido das pessoas e hora (cifrada) a que o formulário foi aberto --}}
        <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
            <label for="website">Não preenchas este campo</label>
            <input id="website" type="text" name="{{ \App\Http\Middleware\ProtecaoFormulariosPublicos::CAMPO_ARMADILHA }}" tabindex="-1" autocomplete="off">
        </div>
        <input type="hidden" name="{{ \App\Http\Middleware\ProtecaoFormulariosPublicos::CAMPO_TEMPO }}" value="{{ \App\Http\Middleware\ProtecaoFormulariosPublicos::marcaTempo() }}">

        <div>
            <label for="name" class="field-label">Nome</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" class="field-input"
                autocomplete="name" required autofocus
                @error('name') aria-invalid="true" aria-describedby="erro-name" @enderror>
            @include('partials.erro', ['campo' => 'name'])
        </div>

        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="field-input"
                placeholder="nome@gmail.com" autocomplete="email" required
                pattern="[^@\s]+@[^@\s]+\.[A-Za-z]{2,}" title="Um email completo, por exemplo nome@gmail.com"
                @error('email') aria-invalid="true" aria-describedby="erro-email" @enderror>
            @include('partials.erro', ['campo' => 'email'])
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">Password</label>
                <input id="password" type="password" name="password" class="field-input" placeholder="••••••••"
                    autocomplete="new-password" required
                    @error('password') aria-invalid="true" aria-describedby="erro-password" @enderror>
            </div>

            <div>
                <label for="password_confirmation" class="field-label">Confirmar</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="field-input"
                    placeholder="••••••••" autocomplete="new-password" required data-confirmar="#password">
            </div>
        </div>
        <p data-confirmar-aviso class="field-help -mt-2" aria-live="polite"></p>
        @include('partials.erro', ['campo' => 'password'])

        {{-- Aceitação expressa dos Termos (a data fica guardada em users.termos_aceites_em).
             A Política de Privacidade é para "tomar conhecimento": o tratamento dos dados
             não se baseia em consentimento, mas na prestação do serviço (RGPD, art. 6.º, n.º 1, b) --}}
        <div>
            <label class="flex items-start gap-3 text-sm text-muted-foreground">
                <input type="checkbox" name="termos" value="1" required @checked(old('termos'))
                    class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer rounded border-border bg-background accent-primary"
                    @error('termos') aria-invalid="true" aria-describedby="erro-termos" @enderror>
                <span>Tenho pelo menos {{ config('legal.idade_minima') }} anos, li e aceito os
                    <a href="{{ route('termos') }}" target="_blank" class="link">Termos de Utilização</a>
                    e tomei conhecimento da <a href="{{ route('privacidade') }}" target="_blank" class="link">Política de Privacidade</a>.</span>
            </label>
            @include('partials.erro', ['campo' => 'termos'])
        </div>

        <button type="submit" class="btn-primary mt-2 w-full py-2.5">Registar</button>
    </form>

    @include('partials.divisor', ['texto' => 'ou'])

    <a href="{{ route('auth.google.redirect') }}" class="btn-white w-full py-2.5">
        @include('partials.google-logo') Entrar com Google
    </a>
    <p class="mt-3 text-center text-xs text-muted-foreground">
        Ao continuar com a Google, aceitas os <a href="{{ route('termos') }}" class="link">Termos de Utilização</a>
        e tomas conhecimento da <a href="{{ route('privacidade') }}" class="link">Política de Privacidade</a>.
    </p>

    <p class="mt-4 text-center text-sm text-muted-foreground">
        Já tens conta? <a href="{{ route('login') }}" class="link">Entrar</a>
    </p>
@endsection
