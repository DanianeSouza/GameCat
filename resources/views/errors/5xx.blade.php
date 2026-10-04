{{-- Qualquer outro erro 5xx sem página própria (ex.: 502, 504) --}}
@include('errors.layout', [
    'codigo' => $exception->getStatusCode(),
    'icone' => 'server-crash',
    'titulo' => 'Serviço indisponível',
    'mensagem' => 'O servidor não conseguiu responder. Tenta novamente daqui a pouco.',
    'acoes' => [
        ['texto' => 'Tentar de novo', 'url' => url()->current(), 'primario' => true],
        ['texto' => 'Ir para o início', 'url' => url('/')],
    ],
])
