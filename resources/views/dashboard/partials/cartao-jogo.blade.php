{{--
    Cartão de um jogo do "Top Avaliados" (dashboard e página inicial).
    Espera $jogo com: id, nome, capa, estudio_nome, media, total_reviews.
    $posicao = lugar no ranking (1 = "Top Rated").
--}}
<a href="{{ route('jogos.show', $jogo->id) }}" data-jogo-id="{{ $jogo->id }}"
    class="group relative flex flex-col overflow-hidden rounded-xl border border-border bg-background transition-all hover:border-primary/40 hover:shadow-[0_0_15px_rgb(77_141_255/0.15)]">
    <div class="relative h-48 w-full overflow-hidden">
        @include('partials.capa', [
            'imagem' => $jogo->capa,
            'nome' => $jogo->nome,
            'id' => $jogo->id,
            'decorativa' => true,
            'classes' => 'h-full w-full opacity-80 transition-[transform,opacity] duration-700 group-hover:scale-110 group-hover:opacity-100',
        ])
        <div class="absolute inset-0 bg-gradient-to-t from-background via-transparent to-transparent"></div>
        @if (($posicao ?? 0) === 1)
            <span class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-lg border border-cyan/20 bg-black/60 px-2.5 py-1 text-xs font-bold text-cyan backdrop-blur-md">
                <i data-lucide="trophy" class="h-3 w-3"></i> Top Rated
            </span>
        @endif
    </div>
    <div class="z-10 -mt-6 flex flex-1 flex-col justify-between p-5">
        <div>
            <h3 class="font-display text-lg font-bold group-hover:text-primary">{{ $jogo->nome }}</h3>
            <p class="text-sm text-muted-foreground">{{ $jogo->estudio_nome }}</p>
        </div>
        <div class="mt-4 flex items-center justify-between gap-2">
            <span class="chip-rating">
                <i data-lucide="star" class="h-4 w-4 fill-gold"></i> {{ number_format($jogo->media, 1) }}
            </span>
            <span class="text-xs font-medium text-muted-foreground">
                {{ $jogo->total_reviews }} {{ $jogo->total_reviews == 1 ? 'review' : 'reviews' }}
            </span>
        </div>
    </div>
</a>
