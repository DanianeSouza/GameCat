@extends('layouts.dashboard')

@section('title', 'Nova plataforma')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <a href="{{ route('plataformas.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar às plataformas
        </a>

        <div>
            <h1 class="page-title">Nova <span class="texto-destaque">plataforma</span></h1>
            <p class="page-subtitle">Uma consola ou sistema onde os jogos correm (ex.: Steam Deck, PlayStation Vita).</p>
        </div>

        <form method="POST" action="{{ route('plataformas.store') }}" class="cartao space-y-8 rounded-2xl p-6 md:p-8">
            @csrf

            <div>
                <label for="nome" class="field-label">Nome da plataforma</label>
                <input id="nome" type="text" name="nome" value="{{ old('nome') }}" class="field-input"
                    maxlength="60" required autofocus @error('nome') aria-invalid="true" aria-describedby="erro-nome" @enderror>
                @include('partials.erro', ['campo' => 'nome'])
            </div>

            <fieldset @error('familia') aria-describedby="erro-familia" @enderror>
                <legend class="field-label">Família</legend>
                <p class="field-help -mt-1 mb-3">A secção onde aparece no site (Mobile, PC ou Consolas).</p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($familias as $chave => $familia)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border bg-secondary/30 px-3 py-2.5 text-sm font-semibold transition-colors has-[:checked]:border-primary has-[:checked]:bg-primary/10 hover:border-primary/40">
                            <input type="radio" name="familia" value="{{ $chave }}" class="accent-[var(--color-primary)]"
                                @checked(old('familia', 'pc') === $chave) required>
                            <i data-lucide="{{ $familia['icone'] }}" class="h-4 w-4 text-primary"></i>
                            {{ $familia['nome'] }}
                        </label>
                    @endforeach
                </div>
                @include('partials.erro', ['campo' => 'familia'])
            </fieldset>

            <div class="flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('plataformas.index') }}" class="btn-ghost">Cancelar</a>
                <button type="submit" class="btn-primary">Criar plataforma</button>
            </div>
        </form>
    </div>
@endsection
