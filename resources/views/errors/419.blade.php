{{-- 419: o token CSRF do formulário expirou (página aberta muito tempo ou sessão terminada) --}}
@include('errors.layout', [
    'codigo' => 419,
    'icone' => 'timer-reset',
    'titulo' => 'A sessão expirou',
    'mensagem' => 'A página esteve aberta demasiado tempo. Volta atrás, recarrega a página e tenta de novo.',
    'acoes' => [
        ['texto' => 'Voltar e recarregar', 'url' => 'voltar', 'primario' => true],
        ['texto' => 'Ir para o início', 'url' => url('/')],
    ],
])
