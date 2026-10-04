@extends('layouts.dashboard')

@section('title', 'Fila de Denúncias')

@section('content')
    <div class="animate-fade-in space-y-6">
        <div>
            <h1 class="flex items-center gap-3 text-3xl font-bold tracking-tight text-gold">
                <i data-lucide="shield-alert" class="h-8 w-8"></i> Fila de Denúncias
            </h1>
            <p class="page-subtitle">Revê as reviews reportadas pela comunidade. Ignora as denúncias ou apaga a review.</p>
        </div>

        <div class="grid gap-4">
            @forelse ($reviewsDenunciadas as $item)
                <article class="glass-card flex flex-col overflow-hidden rounded-2xl border-l-4 border-l-gold sm:flex-row">
                    <div class="flex-1 border-b border-border p-4 sm:border-r sm:border-b-0 sm:p-6">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-foreground">
                                Autor:
                                <a href="{{ route('users.perfil', $item->autor_id) }}" class="hover:text-primary">{{ $item->autor }}</a>
                            </span>
                            <span class="flex items-center gap-1.5 rounded-lg border border-gold/20 bg-gold/10 px-2 py-1 text-xs font-bold text-gold">
                                <i data-lucide="flag" class="h-3 w-3"></i>
                                {{ $item->total_denuncias }} {{ $item->total_denuncias == 1 ? 'denúncia' : 'denúncias' }}
                            </span>
                        </div>

                        <div class="mb-3 flex flex-wrap items-center gap-3 text-sm">
                            <a href="{{ route('jogos.show', $item->jogo_id) }}" class="font-display font-bold text-foreground hover:text-cyan">{{ $item->jogo_nome }}</a>
                            @include('partials.estrelas', ['rating' => $item->rating, 'tamanho' => 'h-3.5 w-3.5'])
                        </div>

                        @if ($item->comentario)
                            <p class="border-l-2 border-border pl-3 text-sm text-foreground/80 italic">"{{ $item->comentario }}"</p>
                        @else
                            <p class="text-xs text-muted-foreground">Review sem comentário (só a classificação).</p>
                        @endif
                    </div>

                    <div class="flex shrink-0 justify-end gap-2 bg-background/50 p-4 sm:flex-col sm:justify-center sm:p-6">
                        <form action="{{ route('admin.denuncias.ignorar', $item->review_id) }}" method="POST" class="flex-1 sm:flex-none"
                            data-confirmar-envio="Ignorar as denúncias desta review?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-secondary w-full px-4 py-2">
                                <i data-lucide="circle-check" class="h-4 w-4 text-primary"></i> Ignorar
                            </button>
                        </form>
                        <form action="{{ route('reviews.destroy', $item->review_id) }}" method="POST" class="flex-1 sm:flex-none"
                            data-confirmar-envio="Apagar definitivamente esta review?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger w-full px-4 py-2">
                                <i data-lucide="trash" class="h-4 w-4"></i> Apagar
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <i data-lucide="circle-check" class="h-6 w-6 text-primary"></i>
                    Não há reviews denunciadas de momento.
                </div>
            @endforelse
        </div>
    </div>
@endsection
