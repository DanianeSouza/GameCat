{{--
    Placar: números principais numa só faixa, como o marcador de uma
    máquina arcade (letra de píxeis, separados por linhas finas). Substitui
    a fila de cartões iguais com ícone.

    $itens: lista de ['rotulo', 'valor', 'sufixo'?, 'nota'?, 'desce'?, 'contar'?]
      nota   texto pequeno por baixo (ex.: "+3 este mês")
      desce  true pinta a nota de vermelho
      contar true anima o número a contar (data-contar, ver interacoes.js)
--}}
<dl class="placar">
    @foreach ($itens as $item)
        <div class="placar__item">
            <dt class="placar__rotulo">{{ $item['rotulo'] }}</dt>
            <dd class="placar__valor">
                <span @if (($item['contar'] ?? false) && is_numeric($item['valor'])) data-contar="{{ $item['valor'] }}" @endif>{{ $item['valor'] }}</span>@if (! empty($item['sufixo']))<span class="placar__sufixo">{{ $item['sufixo'] }}</span>@endif
            </dd>
            @if (! empty($item['nota']))
                <dd @class(['placar__nota', 'is-desce' => $item['desce'] ?? false])>{{ $item['nota'] }}</dd>
            @endif
        </div>
    @endforeach
</dl>
