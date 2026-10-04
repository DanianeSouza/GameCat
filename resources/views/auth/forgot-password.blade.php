@extends('layouts.auth')

@section('title', 'Recuperar password')
@section('heading', 'Recuperar password')
@section('subheading', 'Enviamos-te um link para repores o acesso à tua conta.')

@section('content')
    @if (session('status'))
        <p class="mb-4 flex items-start gap-2 rounded-xl border border-primary/20 bg-primary/10 p-3 text-sm font-medium text-primary" role="status">
            <i data-lucide="mail" class="mt-0.5 h-4 w-4 shrink-0"></i>{{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="field-input"
                placeholder="nome@exemplo.com" autocomplete="email" required autofocus
                @error('email') aria-invalid="true" aria-describedby="erro-email" @enderror>
            @include('partials.erro', ['campo' => 'email'])
        </div>

        <button type="submit" class="btn-primary w-full py-2.5">
            <i data-lucide="mail" class="h-4 w-4"></i> Enviar link
        </button>
    </form>

    <p class="mt-4 text-center text-sm text-muted-foreground">
        Lembraste-te? <a href="{{ route('login') }}" class="link">Entrar</a>
    </p>
@endsection
