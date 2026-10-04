@extends('layouts.auth')

@section('content')
    <div class="auth-split">
        <div class="auth-side">
            <h2><span class="brand-xbox">Xbox</span> <span class="brand-crm">CRM</span></h2>
            <p>Junta-te a nós e organiza a tua biblioteca.</p>
        </div>
        <div class="auth-form-col">
            <div class="auth-card">
                <div class="auth-title-mount" id="register-title-root" data-falling-title data-tag="h1" data-text="Criar Conta"></div>

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Nome</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                    </div>
                    @error('name')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    @error('email')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    @error('password')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror

                    <div class="mb-3">
                        <label class="form-label">Confirmar Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Registar</button>
                </form>

                <hr class="auth-divider">

                <p class="auth-footer-text">
                    Já tens conta? <a href="{{ route('login') }}">Entrar</a>
                </p>
            </div>
        </div>
    </div>

    @push('scripts')
        @vite(['resources/js/react/falling-title.jsx'])
    @endpush
@endsection
