<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b1d">
    <title>@hasSection('title')@yield('title') · @endif {{ config('app.name') }}</title>
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    {{-- Esconde já os elementos que entram com animação (evita "piscar").
         Se o JS não arrancar em 3 s, volta a mostrar tudo. Ver movimento.js --}}
    <script nonce="{{ Vite::cspNonce() }}">
        document.documentElement.classList.add('movimento-ativo');
        // Vindo de outra página do site (ou ao recarregar): sem animação de entrada,
        // para os cliques não parecerem um "piscar" da página toda (ver app.css)
        try {
            const tipo = performance.getEntriesByType('navigation')[0]?.type;
            if (tipo === 'reload' || tipo === 'back_forward' || (document.referrer && new URL(document.referrer).origin === location.origin)) {
                document.documentElement.classList.add('navegacao-interna');
            }
        } catch (e) {}
        setTimeout(() => window.__movimentoPronto || document.documentElement.classList.remove('movimento-ativo'), 3000);
    </script>
    {{-- Necessário para os componentes React (animações) em modo npm run dev --}}
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

{{--
    Layout das páginas de autenticação (login, registo, recuperar password, 2FA...).
    Secções que cada página pode definir:
      heading     título grande por cima do cartão
      subheading  frase curta por baixo do título
      content     o formulário (fica dentro do cartão de vidro)
--}}

<body>
    @include('partials.fundo-site')

    @include('partials.carregamento')

    <div class="relative grid min-h-dvh grid-cols-1 overflow-hidden lg:grid-cols-[minmax(0,1fr)_28rem] xl:grid-cols-[minmax(0,1fr)_32rem]">
        {{-- Brilho ambiente de fundo --}}
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden lg:col-span-2" aria-hidden="true">
            <div class="absolute -top-[20%] -right-[10%] h-[50%] w-[50%] rounded-full bg-primary/10 blur-[120px]"></div>
            <div class="absolute top-[60%] -left-[10%] h-[60%] w-[40%] rounded-full bg-cyan/10 blur-[120px]"></div>
        </div>

        <main class="auth-compacto relative z-10 flex min-w-0 flex-col justify-center border-border bg-background/80 px-4 py-8 backdrop-blur-3xl sm:px-6 lg:order-2 lg:border-l lg:py-6">
            <div class="mx-auto w-full max-w-sm">
                <div class="auth-marca mb-5">
                    @include('partials.brand')
                </div>

                @include('partials.flash')

                <h1 class="mb-1.5 text-2xl font-bold text-foreground md:text-3xl">@yield('heading')</h1>
                @hasSection('subheading')
                    <p class="auth-subtitulo mb-5 text-sm text-muted-foreground">@yield('subheading')</p>
                @endif

                <div class="auth-cartao glass-card relative rounded-2xl border-primary/10 p-5 shadow-2xl md:p-6">
                    <div class="absolute -top-px right-10 left-10 h-px bg-gradient-to-r from-transparent via-primary/50 to-transparent"></div>
                    @yield('content')
                </div>

                <p class="auth-rodape mt-5 text-center text-xs text-muted-foreground">
                    <a href="{{ route('home') }}" class="font-bold hover:text-foreground">Voltar ao catálogo</a>
                    <span class="mx-2" aria-hidden="true">·</span>
                    <a href="{{ route('termos') }}" class="font-bold hover:text-foreground">Termos</a>
                    <span class="mx-2" aria-hidden="true">·</span>
                    <a href="{{ route('privacidade') }}" class="font-bold hover:text-foreground">Privacidade</a>
                </p>
            </div>
        </main>

        {{-- Lado esquerdo (só em ecrãs grandes): uma animação diferente por página.
               Entrar: planeta de partículas (Originkit Particle Saturn).
               Criar conta: estrelas em velocidade de salto (cenas/hiperespaco.js).
               Recuperar password: o mini jogo "Gato corredor" (cenas/corredor.js).
             Sem WebGL ou com "reduzir movimento" fica só o gradiente (o jogo continua). --}}
        @php
            $ladoAuth = match (true) {
                request()->routeIs('register') => 'hiperespaco',
                request()->routeIs('password.request', 'password.reset') => 'corredor',
                default => 'saturno',
            };
        @endphp
        <div class="relative z-0 hidden min-w-0 overflow-hidden bg-gradient-to-br from-accent/30 via-background to-cyan/15 lg:order-1 lg:block">
            @if ($ladoAuth === 'saturno')
                @include('partials.animacao', [
                    'nome' => 'saturno',
                    'classes' => 'absolute inset-0',
                    'props' => [
                        'coreColor' => '#4D8DFF',
                        'ringColor' => '#FF3EC9',
                        'density' => 14,
                        'particleSize' => 16,
                        'glow' => 22,
                        'tilt' => 28,
                        'roll' => -30,
                        'spinSpeed' => 5,
                        'sizePercent' => 130,
                    ],
                ])
            @elseif ($ladoAuth === 'corredor')
                <div class="absolute inset-0 flex flex-col justify-center gap-4 p-10">
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold tracking-wider text-primary uppercase">Enquanto esperas pelo email</p>
                            <h2 class="mt-1 font-display text-3xl font-bold">Joga uma partida</h2>
                            <p class="mt-1 text-sm text-muted-foreground">Espaço ou ↑ salta os bugs · ↓ abaixa para passar debaixo dos drones.</p>
                        </div>
                        @include('partials.botao-som')
                    </div>
                    <div class="relative h-[22rem] overflow-hidden rounded-3xl border border-border bg-background/60">
                        @include('partials.animacao', [
                            'nome' => 'corredor',
                            'interativa' => true,
                            'classes' => 'absolute inset-0 cursor-pointer outline-none',
                        ])
                    </div>
                </div>
            @else
                @include('partials.animacao', [
                    'nome' => 'hiperespaco',
                    'classes' => 'absolute inset-0',
                ])
            @endif
            @unless ($ladoAuth === 'corredor')
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-background via-transparent to-transparent"></div>
            @endunless
        </div>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset('sw.js') }}');
            });
        }
    </script>

    @stack('scripts')
</body>

</html>
