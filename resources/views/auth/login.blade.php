@extends('layouts.auth')

@section('title', 'Entrar')
@section('heading', 'Bem-vindo de volta')
@section('subheading', 'Inicia sessão para avaliar e guardar os teus jogos.')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="field-input"
                placeholder="nome@exemplo.com" autocomplete="email" required autofocus
                @error('email') aria-invalid="true" aria-describedby="erro-email" @enderror>
            @include('partials.erro', ['campo' => 'email'])
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between">
                <label for="password" class="field-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="text-xs font-bold text-primary hover:text-primary/80">Esqueceu?</a>
            </div>
            <input id="password" type="password" name="password" class="field-input" placeholder="••••••••"
                autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="erro-password" @enderror>
            @include('partials.erro', ['campo' => 'password'])
        </div>

        <button type="submit" class="btn-primary group mt-2 w-full py-2.5">
            Entrar
            <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1"></i>
        </button>
    </form>

    @include('partials.divisor', ['texto' => 'ou entrar com'])

    <div class="space-y-3">
        <button type="button" class="btn-secondary w-full py-2.5" data-acao="loginComPasskey">
            <i data-lucide="key-round" class="h-4 w-4"></i> Passkey
        </button>
        <a href="{{ route('auth.google.redirect') }}" class="btn-white w-full py-2.5">
            @include('partials.google-logo') Google
        </a>
        <p class="text-center text-xs text-muted-foreground">
            Ao continuar com a Google, aceitas os <a href="{{ route('termos') }}" class="link">Termos de Utilização</a>
            e tomas conhecimento da <a href="{{ route('privacidade') }}" class="link">Política de Privacidade</a>.
        </p>
    </div>

    <p class="mt-4 text-center text-sm text-muted-foreground">
        Não tens conta? <a href="{{ route('register') }}" class="link">Registar</a>
    </p>

    @push('scripts')
        <script nonce="{{ Vite::cspNonce() }}">
            async function loginComPasskey() {
                if (!window.PublicKeyCredential) {
                    alert('O teu navegador não suporta passkeys.');
                    return;
                }

                try {
                    const optsResp = await fetch('{{ route('passkey.login-options') }}', {
                        headers: { 'Accept': 'application/json' },
                    });
                    const { options } = await optsResp.json();
                    const requestOptions = PublicKeyCredential.parseRequestOptionsFromJSON(options);
                    const credential = await navigator.credentials.get({ publicKey: requestOptions });

                    const loginResp = await fetch('{{ route('passkey.login') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ credential: credential.toJSON() }),
                    });

                    if (loginResp.ok) {
                        const dados = await loginResp.json();
                        window.location.href = dados.redirect || '{{ route('dashboard') }}';
                    } else {
                        const erro = await loginResp.json().catch(() => null);
                        alert((erro && erro.message) || 'Não foi possível iniciar sessão com este passkey.');
                    }
                } catch (e) {
                    alert('Não foi possível usar o passkey: ' + e.message);
                }
            }
            const ACOES = { loginComPasskey };
            // Botões com data-acao="nomeDaFuncao" (sem onclick="...", que a
            // Content-Security-Policy bloqueia)
            document.addEventListener('click', (evento) => {
                const botao = evento.target.closest('[data-acao]');
                const funcao = botao && ACOES[botao.dataset.acao];
                if (funcao) funcao(botao.dataset.id ? Number(botao.dataset.id) : undefined);
            });
        </script>
    @endpush
@endsection
