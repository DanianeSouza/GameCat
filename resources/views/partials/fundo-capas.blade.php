{{--
    Fundo decorativo para os cabeçalhos das páginas: duas filas de capas de
    jogos, inclinadas, a deslizar devagar (param com o rato; paradas com
    "reduzir movimento"). Por omissão as capas vêm do View Composer em
    AppServiceProvider ($capasFundo); uma página pode passar as suas em $capas
    (ex.: só jogos da PlayStation) e mudar a posição em $classes (ex.: num
    mosaico da página inicial). Decorativo: escondido dos leitores de ecrã.
--}}
@php $capasFundo = array_values(array_filter($capas ?? $capasFundo ?? [])); @endphp
@if (count($capasFundo) >= 3)
    <div class="fundo-capas pointer-events-none overflow-hidden {{ $classes ?? 'absolute inset-y-0 right-0 -z-10 hidden w-3/5 opacity-40 md:block' }}" aria-hidden="true">
        <div class="flex h-full -rotate-6 scale-110 flex-col justify-center gap-3">
            @foreach ([false, true] as $inversa)
                <div @class(['fundo-capas__fila', 'fundo-capas__fila--inversa' => $inversa])>
                    {{-- A lista vai duas vezes para a fila dar a volta sem "salto" --}}
                    @foreach ([...$capasFundo, ...$capasFundo] as $capa)
                        <img src="{{ \App\Support\Imagens::urlMiniatura($capa) }}" alt="" loading="lazy" decoding="async"
                            class="aspect-video w-44 shrink-0 rounded-lg object-cover">
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endif
