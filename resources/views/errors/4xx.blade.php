{{-- Qualquer outro erro 4xx sem página própria (ex.: 405, 413) --}}
@include('errors.layout', [
    'codigo' => $exception->getStatusCode(),
    'icone' => 'circle-alert',
    'titulo' => 'Pedido inválido',
    'mensagem' => 'Não foi possível tratar este pedido. Volta atrás e tenta de novo.',
    'acoes' => [
        ['texto' => 'Voltar atrás', 'url' => 'voltar', 'primario' => true],
        ['texto' => 'Ir para o início', 'url' => url('/')],
    ],
])
