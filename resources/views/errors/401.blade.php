@include('errors.layout', [
    'codigo' => 401,
    'icone' => 'log-in',
    'titulo' => 'Precisas de entrar',
    'mensagem' => 'Esta página só está disponível para utilizadores com sessão iniciada.',
    'acoes' => [
        ['texto' => 'Entrar', 'url' => route('login'), 'primario' => true],
        ['texto' => 'Voltar ao início', 'url' => url('/')],
    ],
])
