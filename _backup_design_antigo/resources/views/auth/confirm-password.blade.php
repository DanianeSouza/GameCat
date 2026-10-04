@extends('layouts.auth')

@section('content')
    <div class="auth-split">
        <div class="auth-side">
            <h2>Xbox CRM</h2>
            <p>Só mais um passo — confirma a tua password para continuar.</p>
        </div>
        <div class="auth-form-col">
            <div class="auth-card">
                <h1>Confirmar Password</h1>
                <p class="card-meta mb-3">
                    Esta é uma área sensível da tua conta (segurança). Por favor, confirma a tua password antes de continuar.
                </p>

                <form method="POST" action="{{ route('password.confirm') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required autofocus>
                    </div>
                    @error('password')
                        <p class="text-danger">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="btn btn-primary">Confirmar</button>
                </form>
            </div>
        </div>
    </div>
@endsection
