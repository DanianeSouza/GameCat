@extends('layouts.auth')

@section('title', 'Confirmar password')
@section('heading', 'Confirmar password')
@section('subheading', 'Só mais um passo: confirma a tua password para continuar.')

@section('content')
    <p class="mb-4 flex items-start gap-2 text-sm text-muted-foreground">
        <i data-lucide="lock" class="mt-0.5 h-4 w-4 shrink-0 text-primary"></i>
        Esta é uma área sensível da tua conta (segurança). Confirma a tua password antes de continuar.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password" class="field-label">Password</label>
            <input id="password" type="password" name="password" class="field-input" placeholder="••••••••"
                autocomplete="current-password" required autofocus
                @error('password') aria-invalid="true" aria-describedby="erro-password" @enderror>
            @include('partials.erro', ['campo' => 'password'])
        </div>

        <button type="submit" class="btn-primary w-full py-2.5">Confirmar</button>
    </form>
@endsection
