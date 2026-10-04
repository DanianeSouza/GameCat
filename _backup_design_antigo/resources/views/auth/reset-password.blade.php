@extends('layouts.auth')

@section('content')
    <div class="auth-split">
        <div class="auth-side">
            <h2>Xbox CRM</h2>
            <p>Define uma password nova</p>
        </div>
        <div class="auth-form-col">
            <div class="auth-card">
                <h1>Nova password</h1>
                <p class="auth-subtitle">Escolhe uma password nova para a tua conta.</p>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">
                    <input type="hidden" name="email" value="{{ $request->email }}">

                    <div class="mb-3">
                        <label class="form-label">Nova password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirmar password</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Guardar</button>
                </form>
            </div>
        </div>
    </div>
@endsection
