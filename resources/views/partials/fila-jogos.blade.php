{{--
    Fila horizontal de capas com setas ‹ › (sem barra de scroll).
    Parâmetros: $id, $titulo, $jogos e, opcionais, $subtitulo, $icone, $link
    ("Ver todos"). Se um jogo tiver ->selo, aparece no canto da capa.
--}}
<section class="space-y-4" aria-labelledby="titulo-{{ $id }}">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 id="titulo-{{ $id }}" class="section-title">
                @isset($icone)<i data-lucide="{{ $icone }}" class="h-5 w-5 text-primary"></i>@endisset
                {{ $titulo }}
            </h2>
            @isset($subtitulo)<p class="mt-1 text-sm text-muted-foreground">{{ $subtitulo }}</p>@endisset
        </div>
        @if (! empty($link))
            <a href="{{ $link }}" class="shrink-0 text-sm font-semibold text-primary hover:text-primary/80">Ver todos</a>
        @endif
    </div>
    <div data-carrossel class="relative">
        <div data-carrossel-pista class="carrossel-pista -mx-1 -mt-3 flex gap-4 px-1 pt-4 pb-2">
            @foreach ($jogos as $jogo)
                @include('partials.cartao-capa', ['jogo' => $jogo, 'i' => $loop->index, 'classes' => 'w-64 shrink-0 snap-start sm:w-72', 'selo' => $jogo->selo ?? null])
            @endforeach
        </div>
        @include('partials.setas-carrossel', ['rotulo' => mb_strtolower($titulo)])
    </div>
</section>
