@extends('layouts.auth')

@section('content')
    <div class="auth-split">
        <div class="auth-side">
            <h2>Xbox CRM</h2>
            <p>Confirma o teu email para continuares</p>
        </div>
        <div class="auth-form-col">
            <div class="auth-card">
                <h1>Verifica o teu email</h1>
                <p class="auth-subtitle">
                    Enviámos um link de confirmação para o teu email. Clica nele para ativares a tua conta.
                </p>

                @if (session('status') == 'verification-link-sent')
                    <p class="text-success">Enviámos um novo link de confirmação para o teu email.</p>
                @endif

                <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-primary">Reenviar email de confirmação</button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-light">Sair</button>
                </form>
            </div>
        </div>
    </div>
@endsection
