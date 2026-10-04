{{--
    Lugar para uma animação WebGL da Originkit (montada por resources/js/animacoes.js).

    Parâmetros:
      nome     nome registado em animacoes.js (ex.: 'tornado')
      props    array com as opções do componente (cores, velocidade...)
      classes  classes Tailwind de posição/tamanho (ex.: 'absolute inset-0')
      interativa  true quando o visitante pode arrastar/clicar (ex.: galeria 3D);
               por omissão é só decorativa e não apanha cliques

    As decorativas ficam com aria-hidden e sem foco. As interativas (jogos)
    não: o próprio jogo dá-lhes foco, um papel e uma descrição. Se a animação não carregar (sem
    WebGL ou com "reduzir movimento"), o div fica vazio e o design continua igual.
--}}
<div data-animacao="{{ $nome }}" data-props="{{ json_encode($props ?? [], JSON_UNESCAPED_SLASHES) }}"
    class="animacao {{ ($interativa ?? false) ? 'animacao--interativa' : '' }} {{ $classes ?? '' }}" @unless ($interativa ?? false) aria-hidden="true" @endunless></div>
