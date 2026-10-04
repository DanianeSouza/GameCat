@include('errors.layout', [
    'codigo' => 403,
    'icone' => 'shield-x',
    'titulo' => 'Acesso negado',
    'mensagem' => 'A tua conta não tem permissão para ver esta página ou fazer esta ação.',
    'acoes' => [
        ['texto' => 'Voltar atrás', 'url' => 'voltar', 'primario' => true],
        ['texto' => 'Ir para o início', 'url' => url('/')],
    ],
])
