{{--
    Setas ‹ › de um carrossel horizontal (sem barra de scroll).
    Usar dentro de um elemento [data-carrossel] que tenha a fila em
    [data-carrossel-pista]. O comportamento está em resources/js/galeria.js.
    $rotulo: o que o carrossel mostra (para os leitores de ecrã).
--}}
<button type="button" data-carrossel-anterior class="seta-carrossel seta-carrossel--lado seta-carrossel--esquerda" aria-label="Ver {{ $rotulo ?? 'itens' }} anteriores" disabled>
    <i data-lucide="chevron-left" class="h-5 w-5"></i>
</button>
<button type="button" data-carrossel-seguinte class="seta-carrossel seta-carrossel--lado seta-carrossel--direita" aria-label="Ver mais {{ $rotulo ?? 'itens' }}">
    <i data-lucide="chevron-right" class="h-5 w-5"></i>
</button>
