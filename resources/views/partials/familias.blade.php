{{--
    Etiquetas pequenas com as famílias de plataforma de um jogo
    (ex.: "PC  PS  Xbox"). Texto e não logótipos: as marcas pertencem
    aos fabricantes e o texto é lido pelos leitores de ecrã.

    Parâmetros:
      $familias  array de famílias (ex.: ['pc', 'playstation'])
      $classes   classes extra (opcional)
--}}
@if (! empty($familias))
    <span class="flex flex-wrap gap-1 {{ $classes ?? '' }}">
        <span class="sr-only">Plataformas:</span>
        @foreach ($familias as $familia)
            <span class="etiqueta-familia" title="{{ \App\Support\Plataformas::nome($familia) }}">{{ \App\Support\Plataformas::FAMILIAS[$familia]['curto'] ?? $familia }}</span>
        @endforeach
    </span>
@endif
