{{--
    Cartão de jogo com a capa em destaque (formato 16:9, como as imagens da RAWG).
    Usado no catálogo, nas montras, nas secções de plataformas e nas editoras.

    Parâmetros:
      $jogo        objeto com id, nome, capa e, se existirem, cor, estudio_nome, genero,
                   data_lancamento, media_rating, pegi, descricao e familias
      $i           posição na lista, para a entrada em cascata (opcional)
      $classes     classes extra para o cartão (opcional)
      $detalhado   true no catálogo: ao passar o rato mostra um resumo da descrição
      $prioridade  true nos primeiros cartões do topo da página: a capa carrega
                   de imediato e com prioridade (sem "lazy")
      $selo        ['icone' => ..., 'texto' => ...] mostrado no canto da capa (secções do início:
                   nota da crítica, tamanho, prémio...) (opcional)
--}}
@php
    $ano = ! empty($jogo->data_lancamento) ? \Carbon\Carbon::parse($jogo->data_lancamento)->year : null;
    $resumo = ($detalhado ?? false) && ! empty($jogo->descricao) ? \Illuminate\Support\Str::limit($jogo->descricao, 170) : null;
@endphp
<a href="{{ route('jogos.show', $jogo->id) }}" data-revelar data-inclinar data-jogo-id="{{ $jogo->id }}"
    style="--i: {{ $i ?? 0 }}; @if (! empty($jogo->cor)) --cor: {{ $jogo->cor }}; @endif"
    class="cartao-jogo group relative flex flex-col overflow-hidden rounded-2xl border border-border bg-card-solid {{ $classes ?? '' }}">
    <div class="esqueleto relative aspect-video overflow-hidden bg-secondary">
        @if (! empty($jogo->capa))
            {{-- Miniatura WebP (800 px) para o cartão; o original (1600 px) só em ecrãs
                 onde o cartão fica muito largo. O browser escolhe pela largura real. --}}
            <img src="{{ \App\Support\Imagens::urlMiniatura($jogo->capa) }}"
                srcset="{{ \App\Support\Imagens::urlMiniatura($jogo->capa) }} 800w, {{ asset('storage/' . $jogo->capa) }} 1600w"
                sizes="(min-width: 1536px) 22vw, (min-width: 1024px) 30vw, (min-width: 640px) 46vw, 92vw"
                alt="" loading="{{ ($prioridade ?? false) ? 'eager' : 'lazy' }}" decoding="async"
                @if ($prioridade ?? false) fetchpriority="high" @endif
                class="cartao-jogo__imagem img-suave h-full w-full object-cover">
        @else
            @include('partials.capa', ['imagem' => null, 'nome' => $jogo->nome, 'id' => $jogo->id, 'classes' => 'h-full w-full', 'decorativa' => true])
        @endif
        {{-- Escurece só a parte de baixo (para o PEGI e a nota se lerem), sem tirar nitidez à capa --}}
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-black/70 to-transparent"></div>

        @if (! empty($jogo->genero))
            <span class="absolute top-3 left-3 rounded-md bg-black/60 px-2 py-1 text-[11px] font-semibold text-white backdrop-blur-md">{{ $jogo->genero }}</span>
        @endif

        @if (! empty($selo))
            <span class="absolute top-3 right-3 z-[1] inline-flex max-w-[70%] items-center gap-1 truncate rounded-md bg-black/70 px-2 py-1 text-[11px] font-bold text-white backdrop-blur-md">
                <i data-lucide="{{ $selo['icone'] }}" class="h-3.5 w-3.5 shrink-0 {{ $selo['cor'] ?? 'text-gold' }}"></i> <span class="truncate">{{ $selo['texto'] }}</span>
            </span>
        @endif

        {{-- Nota da comunidade e PEGI, sobre a parte de baixo da capa --}}
        @if (! empty($jogo->media_rating) || ! empty($jogo->pegi))
            <span class="absolute bottom-3 left-3 z-[1] flex items-center gap-1.5">
                @if (! empty($jogo->media_rating))
                    <span class="inline-flex items-center gap-1 rounded-md bg-black/60 px-2 py-1 text-xs font-bold text-gold tabular-nums backdrop-blur-md">
                        <i data-lucide="star" class="h-3.5 w-3.5 fill-gold"></i> {{ number_format($jogo->media_rating, 1) }}
                        <span class="sr-only">de 5 estrelas</span>
                    </span>
                @endif
                @if (! empty($jogo->pegi))
                    <span class="rounded-md bg-black/60 px-2 py-1 text-[11px] font-bold text-white backdrop-blur-md">PEGI {{ $jogo->pegi }}</span>
                @endif
            </span>
        @endif

        {{-- Resumo ao passar o rato (só no catálogo). Repete a descrição da ficha,
             por isso fica escondido dos leitores de ecrã --}}
        @if ($resumo)
            <span aria-hidden="true"
                class="cartao-jogo__resumo absolute inset-0 z-[2] flex flex-col justify-end bg-gradient-to-t from-black/95 via-black/80 to-black/40 p-4 text-left">
                <span class="line-clamp-4 text-xs leading-relaxed text-white/90">{{ $resumo }}</span>
                <span class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-primary">Ver jogo <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></span>
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1 p-4">
        <h3 class="font-display text-base leading-snug font-bold text-balance text-foreground group-hover:text-primary">{{ $jogo->nome }}</h3>
        <p class="truncate text-xs text-muted-foreground">
            {{ $jogo->estudio_nome ?? '' }}@if (! empty($jogo->estudio_nome) && $ano) · @endif{{ $ano }}
        </p>
        @include('partials.familias', ['familias' => $jogo->familias ?? [], 'classes' => 'mt-auto pt-2'])
    </div>
</a>
