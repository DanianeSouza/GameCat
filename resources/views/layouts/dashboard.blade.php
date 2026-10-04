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
        // Gaveta fixada ao lado (navegação "gaveta"): já aberta, sem saltos ao carregar
        try {
            if (localStorage.getItem('gamecat:gaveta-fixa') === '1') document.documentElement.classList.add('gaveta-fixa');
        } catch (e) {}
    </script>
    {{-- Necessário para os componentes React (animações) em modo npm run dev --}}
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body data-navegacao="{{ $navegacao }}">
    @include('partials.fundo-site')

    @include('partials.carregamento')

    <a href="#conteudo"
        class="sr-only z-[100] rounded-xl bg-primary px-4 py-2 text-sm font-bold text-primary-foreground focus:not-sr-only focus:fixed focus:top-4 focus:left-4">
        Saltar para o conteúdo
    </a>

    {{-- Três formas de navegação (config/interface.php): lateral (original),
         gaveta (cabeçalho + gaveta) e rail (barra de ícones + gaveta) --}}
    @if ($navegacao === 'lateral')
    <div class="flex min-h-dvh">
        {{-- Barra lateral (desktop) --}}
        <aside class="sticky top-0 z-10 hidden h-dvh w-64 shrink-0 flex-col border-r border-border bg-background lg:flex">
            <div class="flex h-20 items-center px-6">
                @include('partials.brand')
            </div>

            <div class="flex-1 overflow-y-auto px-4 py-6">
                @include('partials.nav')
            </div>

            {{-- Crédito obrigatório da RAWG também à vista na barra lateral --}}
            <p class="border-t border-border/60 px-6 py-4 text-[11px] leading-relaxed text-muted-foreground">
                Dados e imagens: <a href="https://rawg.io" target="_blank" rel="noopener" class="font-semibold hover:text-foreground">RAWG</a>
            </p>
        </aside>

        <div class="relative flex min-w-0 flex-1 flex-col">
            {{-- Cabeçalho (mobile e tablet) --}}
            <header class="sticky top-0 z-40 flex h-16 items-center justify-between border-b border-border bg-background/80 px-4 backdrop-blur-xl lg:hidden">
                @include('partials.brand', ['compacto' => true])
                <button type="button" data-pesquisa-abrir aria-haspopup="dialog" aria-controls="pesquisa-rapida"
                    class="ml-auto rounded-lg p-2 text-muted-foreground hover:bg-secondary hover:text-foreground" aria-label="Pesquisar">
                    <i data-lucide="search" class="h-5 w-5"></i>
                </button>
                <button type="button" data-menu-toggle aria-controls="menu-mobile" aria-expanded="false"
                    class="rounded-lg p-2 text-muted-foreground hover:bg-secondary hover:text-foreground" aria-label="Abrir menu">
                    <i data-lucide="menu" class="h-6 w-6" data-icon-open></i>
                    <i data-lucide="x" class="h-6 w-6" data-icon-close hidden></i>
                </button>
            </header>

            <div id="menu-mobile" hidden
                class="fixed inset-x-0 top-16 bottom-0 z-50 overflow-y-auto bg-background/95 p-6 backdrop-blur-3xl lg:hidden">
                @include('partials.nav', ['mobile' => true])

                <div class="my-2 h-px w-full bg-border"></div>

                @auth
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="flex w-full items-center gap-4 rounded-xl px-4 py-4 text-base font-bold text-danger hover:bg-danger/10">
                            <i data-lucide="log-out" class="h-6 w-6"></i> Terminar Sessão
                        </button>
                    </form>
                @else
                    <div class="flex flex-col gap-3 pt-2">
                        <a href="{{ route('register') }}" class="btn-primary w-full py-3">Criar conta</a>
                        <a href="{{ route('login') }}" class="btn-secondary w-full py-3">Entrar</a>
                    </div>
                @endauth
            </div>

            @include('partials.barra-topo')
    @else
    <div class="flex min-h-dvh">
        @if ($navegacao === 'rail')
            @include('partials.rail')
        @endif

        <div class="relative flex min-w-0 flex-1 flex-col">
            @include('partials.cabecalho', ['variante' => $navegacao])
    @endif

            <main id="conteudo" class="relative flex-1 p-4 md:p-8 lg:p-10">
                <div class="relative mx-auto max-w-7xl">
                    @include('partials.flash')

                    @yield('content')
                </div>
            </main>

            @include('partials.rodape')
        </div>
    </div>

    @if ($navegacao !== 'lateral')
        @include('partials.pilula', ['variante' => $navegacao])
        @include('partials.gaveta', ['variante' => $navegacao])
    @endif

    @include('partials.pesquisa-rapida')

    <script nonce="{{ Vite::cspNonce() }}">
        // Regista o service worker para o site poder ser instalado (PWA)
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset('sw.js') }}');
            });
        }
    </script>

    {{-- Ponto de extensão para scripts específicos de uma página (ex.: gráfico com Chart.js) --}}
    @stack('scripts')
</body>

</html>
