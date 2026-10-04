{{-- 500: erro inesperado no servidor. Nunca mostra detalhes técnicos;
     esses ficam em storage/logs/laravel.log. --}}
@include('errors.layout', [
    'codigo' => 500,
    'icone' => 'server-crash',
    'titulo' => 'Algo correu mal',
    'mensagem' => 'Ocorreu um erro inesperado do nosso lado. Já ficou registado; tenta novamente daqui a pouco.',
    'acoes' => [
        ['texto' => 'Tentar de novo', 'url' => url()->current(), 'primario' => true],
        ['texto' => 'Ir para o início', 'url' => url('/')],
    ],
])
