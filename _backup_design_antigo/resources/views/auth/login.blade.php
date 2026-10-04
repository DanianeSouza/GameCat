@extends('layouts.auth')

@section('content')
    <div class="auth-split">
        <div class="auth-side">
            <h2><span class="brand-xbox">Xbox</span> <span class="brand-crm">CRM</span></h2>
            <p>Gere todo o ecossistema num só lugar.</p>
        </div>
        <div class="auth-form-col">
            <div class="auth-card">
                <div class="auth-title-mount" id="login-title-root" data-falling-title data-tag="h1" data-text="Entrar na conta"></div>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    @error('email')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror

                    <div class="mb-3">
                        <div class="auth-label-row">
                            <label class="form-label">Password</label>
                            <a href="{{ route('password.request') }}" class="auth-link-small">Esqueceu a password?</a>
                        </div>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    @error('password')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="btn btn-primary">Entrar</button>
                </form>

                <hr class="auth-divider">

                <button type="button" class="btn btn-outline-light w-100" onclick="loginComPasskey()">Entrar com Passkey</button>

                <a href="{{ route('auth.google.redirect') }}" class="btn btn-outline-light w-100 mt-2">Entrar com a Google</a>

                <hr class="auth-divider">

                <p class="auth-footer-text">
                    Não tens conta? <a href="{{ route('register') }}">Registar</a>
                </p>
            </div>
        </div>
    </div>

    @push('scripts')
        @vite(['resources/js/react/falling-title.jsx'])
        <script>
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
        </script>
    @endpush
@endsection
