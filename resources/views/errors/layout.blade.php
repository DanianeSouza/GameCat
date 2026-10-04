{{--
    Molde das páginas de erro (404, 403, 419, 429, 500, 503...).

    De propósito NÃO usa o layout "dashboard": esse layout lê o utilizador
    autenticado e faz consultas à base de dados (menu, badges). Se o erro
    for justamente a base de dados em baixo (erro 500), a página de erro
    também falhava. Aqui só há HTML, CSS e links simples.

    Variáveis (todas definidas pela página de cada código):
      $codigo     número do erro mostrado no topo
      $icone      nome do ícone Lucide
      $titulo     título curto
      $mensagem   explicação para o utilizador (nunca detalhes técnicos)
      $acoes      lista de botões: [['texto' => ..., 'url' => ..., 'primario' => bool], ...]
                  'url' => 'voltar' significa "página anterior" (ver abaixo)
--}}
@php
    // Endereço do botão "Voltar": a página anterior só é usada se for deste
    // site (nunca um link externo) e diferente da atual; senão, o início.
    $anterior = url()->previous();
    $voltar = (parse_url($anterior, PHP_URL_HOST) === request()->getHost() && $anterior !== url()->current())
        ? $anterior
        : url('/');
@endphp
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#070b1d">
    <meta name="robots" content="noindex">
    <title>{{ $titulo }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    {{-- Necessário para os componentes React (animações) em modo npm run dev --}}
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @include('partials.fundo-site')

    <div class="relative flex min-h-dvh flex-col overflow-hidden">
        {{-- Chuva de caracteres (Originkit Glyph Ripple): ondula com o cursor.
             Em canvas 2D, sem base de dados nem pedidos extra. --}}
        @include('partials.animacao', [
            'nome' => 'chuva-glifos',
            'interativa' => true,
            'classes' => 'absolute inset-0 z-0 opacity-50',
            'props' => [
                'background' => 'transparent',
                'textColor' => '#3B4658',
                'accent' => '#4D8DFF',
                'speed' => 45,
                'rain' => 80,
            ],
        ])

        {{-- Brilho ambiente de fundo --}}
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <div class="absolute -top-[20%] -right-[10%] h-[50%] w-[50%] rounded-full bg-primary/10 blur-[120px]"></div>
            <div class="absolute top-[60%] -left-[10%] h-[60%] w-[40%] rounded-full bg-cyan/10 blur-[120px]"></div>
        </div>

        <header class="relative z-10 px-4 py-6 sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-3 rounded-xl">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-primary to-accent shadow-[0_0_15px_rgb(77_141_255/0.3)]">
                    <i data-lucide="gamepad-2" class="h-6 w-6 text-primary-foreground"></i>
                </span>
                <span class="font-display text-xl font-bold tracking-tight text-gradient">{{ config('app.name') }}</span>
            </a>
        </header>

        <main id="conteudo" class="relative z-10 flex flex-1 items-center justify-center px-4 pb-16">
            <div class="glass-card relative w-full max-w-lg overflow-hidden rounded-2xl p-8 text-center md:p-10">
                <div class="pointer-events-none absolute -top-16 left-1/2 h-48 w-48 -translate-x-1/2 rounded-full bg-primary/10 blur-[80px]" aria-hidden="true"></div>
                <span class="relative mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-secondary">
                    <i data-lucide="{{ $icone }}" class="h-7 w-7 text-muted-foreground"></i>
                </span>
                <p class="relative font-display text-sm font-bold text-primary">Erro {{ $codigo }}</p>
                <h1 class="relative mt-2 text-3xl font-bold text-foreground">{{ $titulo }}</h1>
                <p class="relative mx-auto mt-3 max-w-[42ch] text-muted-foreground">{{ $mensagem }}</p>

                <div class="relative mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    @foreach ($acoes as $acao)
                        <a href="{{ $acao['url'] === 'voltar' ? $voltar : $acao['url'] }}" class="{{ ($acao['primario'] ?? false) ? 'btn-primary' : 'btn-secondary' }}">{{ $acao['texto'] }}</a>
                    @endforeach
                </div>
            </div>
        </main>
    </div>
</body>

</html>
