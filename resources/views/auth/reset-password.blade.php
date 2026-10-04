@extends('layouts.auth')

@section('title', 'Nova password')
@section('heading', 'Nova password')
@section('subheading', 'Escolhe uma password nova para a tua conta.')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <input type="hidden" name="email" value="{{ $request->email }}">

        @include('partials.erro', ['campo' => 'email'])

        <div>
            <label for="password" class="field-label">Nova password</label>
            <input id="password" type="password" name="password" class="field-input" placeholder="••••••••"
                autocomplete="new-password" required autofocus
                @error('password') aria-invalid="true" aria-describedby="erro-password" @enderror>
            @include('partials.erro', ['campo' => 'password'])
        </div>

        <div>
            <label for="password_confirmation" class="field-label">Confirmar password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="field-input"
                placeholder="••••••••" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn-primary w-full py-2.5">Guardar</button>
    </form>
@endsection
