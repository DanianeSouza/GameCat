@extends('layouts.auth')

@section('content')
    <div class="auth-split">
        <div class="auth-side">
            <h2>Xbox CRM</h2>
            <p>Recupera o acesso à tua conta</p>
        </div>
        <div class="auth-form-col">
            <div class="auth-card">
                <h1>Recuperar password</h1>
                <p class="auth-subtitle">Enviamos-te um link para repores o acesso.</p>

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Enviar link</button>
                </form>
            </div>
        </div>
    </div>
@endsection
