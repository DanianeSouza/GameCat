{{--
    Mosaico com as capas dos jogos de um estúdio (os estúdios não têm
    logótipo na RAWG, por isso mostra-se o trabalho deles).
    1 capa: ocupa tudo. 2-3 capas: uma grande à esquerda e as outras empilhadas.

    Parâmetros:
      $capas    array de caminhos (até 3)
      $classes  altura/forma do mosaico (ex.: 'h-36 rounded-t-2xl')
--}}
@php $capas = array_values($capas ?? []); @endphp
<div class="mosaico relative grid overflow-hidden bg-secondary {{ count($capas) > 1 ? 'grid-cols-[2fr_1fr] grid-rows-2 gap-0.5' : '' }} {{ $classes ?? '' }}" aria-hidden="true">
    @forelse ($capas as $indice => $capa)
        <div @class(['esqueleto overflow-hidden', 'row-span-2' => count($capas) > 1 && ($indice === 0 || count($capas) === 2)])>
            <img src="{{ \App\Support\Imagens::urlMiniatura($capa) }}" alt="" loading="lazy" decoding="async" class="img-suave h-full w-full object-cover">
        </div>
    @empty
        <div class="h-full w-full bg-gradient-to-br from-violet/25 via-secondary to-background"></div>
    @endforelse
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-card-solid via-card-solid/20 to-transparent"></div>
</div>
