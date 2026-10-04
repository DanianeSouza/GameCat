{{--
    Fundo animado de todo o site (decorativo, atrás de tudo):
      - três "auroras" de luz azul, magenta e ciano a deslizar devagar;
      - um chão em grelha, em perspetiva, a avançar como numa pista de jogo retro;
      - píxeis soltos a subir lentamente.
    Só usa transform/opacity (corre na placa gráfica) e para com
    "reduzir movimento". Estilos em resources/css/app.css (.fundo-site).
--}}
@php
    // Posições fixas (semente) para os píxeis não mudarem de página para página
    mt_srand(2025055);
    $pixeis = function (int $quantos) {
        $pontos = [];
        for ($i = 0; $i < $quantos; $i++) {
            $x = mt_rand(0, 1000) / 10;
            $y = mt_rand(0, 1000) / 10;
            $cor = ['77 141 255', '255 62 201', '34 211 238', '203 213 225'][mt_rand(0, 3)];
            $alfa = mt_rand(25, 60) / 100;
            // Cada píxel aparece duas vezes (y e y+100vh) para o ciclo não dar salto
            $pontos[] = "{$x}vw {$y}vh rgb({$cor} / {$alfa})";
            $pontos[] = "{$x}vw " . ($y + 100) . "vh rgb({$cor} / {$alfa})";
        }
        return implode(',', $pontos);
    };
    $camadaPerto = $pixeis(26);
    $camadaLonge = $pixeis(40);
    mt_srand();
@endphp
<div class="fundo-site" aria-hidden="true">
    <div class="fundo-site__aurora fundo-site__aurora--azul"></div>
    <div class="fundo-site__aurora fundo-site__aurora--magenta"></div>
    <div class="fundo-site__aurora fundo-site__aurora--ciano"></div>
    <div class="fundo-site__chao"><div class="fundo-site__grelha"></div></div>
    <div class="fundo-site__pixeis fundo-site__pixeis--longe" style="box-shadow: {{ $camadaLonge }}"></div>
    <div class="fundo-site__pixeis fundo-site__pixeis--perto" style="box-shadow: {{ $camadaPerto }}"></div>
</div>
