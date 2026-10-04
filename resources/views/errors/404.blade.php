@include('errors.layout', [
    'codigo' => 404,
    'icone' => 'gamepad-2',
    'titulo' => 'Página não encontrada',
    'mensagem' => 'O link que seguiste não existe ou o conteúdo foi removido.',
    'acoes' => [
        ['texto' => 'Voltar ao início', 'url' => url('/'), 'primario' => true],
        ['texto' => 'Ver jogos', 'url' => route('jogos.index')],
    ],
])
