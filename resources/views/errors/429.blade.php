{{-- 429: limite de pedidos ultrapassado (ex.: demasiadas tentativas de login) --}}
@include('errors.layout', [
    'codigo' => 429,
    'icone' => 'hourglass',
    'titulo' => 'Demasiados pedidos',
    'mensagem' => 'Fizeste muitos pedidos seguidos. Espera um minuto e tenta outra vez.',
    'acoes' => [
        ['texto' => 'Voltar atrás', 'url' => 'voltar', 'primario' => true],
        ['texto' => 'Ir para o início', 'url' => url('/')],
    ],
])
