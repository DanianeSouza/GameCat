{{-- 503: site em manutenção (php artisan down) ou serviço indisponível --}}
@include('errors.layout', [
    'codigo' => 503,
    'icone' => 'wrench',
    'titulo' => 'Em manutenção',
    'mensagem' => 'Estamos a fazer melhorias no ' . config('app.name') . '. Volta daqui a alguns minutos.',
    'acoes' => [
        ['texto' => 'Tentar de novo', 'url' => url()->current(), 'primario' => true],
    ],
])
