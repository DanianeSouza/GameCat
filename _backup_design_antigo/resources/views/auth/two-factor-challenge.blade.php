@extends('layouts.auth')

@section('content')
    <div class="auth-split">
        <div class="auth-side">
            <h2>Xbox CRM</h2>
            <p>Verificação em dois passos — introduz o código da tua aplicação de autenticação.</p>
        </div>
        <div class="auth-form-col">
            <div class="auth-card">
                <h1>Verificação em Dois Fatores</h1>

                <div id="bloco-codigo">
                    <p class="card-meta mb-3">Introduz o código de 6 dígitos gerado pela tua aplicação de autenticação.</p>
                    <form method="POST" action="{{ route('two-factor.login') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Código</label>
                            <input type="text" name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" autofocus>
                        </div>
                        @error('code')
                            <p class="text-danger">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="btn btn-primary">Verificar</button>
                    </form>
                    <p class="auth-footer-text">
                        Não tens acesso à aplicação?
                        <a href="#" onclick="document.getElementById('bloco-codigo').style.display='none'; document.getElementById('bloco-recuperacao').style.display='block'; return false;">
                            Usa um código de recuperação
                        </a>
                    </p>
                </div>

                <div id="bloco-recuperacao" style="display: none;">
                    <p class="card-meta mb-3">Introduz um dos códigos de recuperação que guardaste ao ativar o 2FA.</p>
                    <form method="POST" action="{{ route('two-factor.login') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Código de Recuperação</label>
                            <input type="text" name="recovery_code" class="form-control" autofocus>
                        </div>
                        @error('recovery_code')
                            <p class="text-danger">{{ $message }}</p>
                        @enderror

                        <button type="submit" class="btn btn-primary">Verificar</button>
                    </form>
                    <p class="auth-footer-text">
                        <a href="#" onclick="document.getElementById('bloco-recuperacao').style.display='none'; document.getElementById('bloco-codigo').style.display='block'; return false;">
                            Usar o código da aplicação em vez disso
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
