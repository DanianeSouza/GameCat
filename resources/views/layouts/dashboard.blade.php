<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="url-sugestoes" content="{{ route('pesquisa.sugestoes') }}">
    <meta name="theme-color" content="#04060f">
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
        // Gaveta fixada ao lado: já aberta, sem saltos ao carregar
        try {
            if (localStorage.getItem('gamecat:gaveta-fixa') === '1') document.documentElement.classList.add('gaveta-fixa');
        } catch (e) {}
    </script>
    {{-- Necessário para os componentes React (animações) em modo npm run dev --}}
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

{{-- .site: fundo mais escuro que o do ecrã de entrar, para dar ênfase aos cartões e botões --}}
<body class="site">
    @include('partials.fundo-site')

    @include('partials.carregamento')

    <a href="#conteudo"
        class="sr-only z-[100] rounded-xl bg-primary px-4 py-2 text-sm font-bold text-primary-foreground focus:not-sr-only focus:fixed focus:top-4 focus:left-4">
        Saltar para o conteúdo
    </a>

    {{-- Navegação: cabeçalho no topo e uma gaveta com o menu completo, aberta pelo
         botão de menu ou pela pílula que acompanha o scroll (ver navegacao.js) --}}
    <div class="flex min-h-dvh flex-col">
        @include('partials.cabecalho')

        <main id="conteudo" class="relative flex-1 p-4 md:p-8 lg:p-10">
            <div class="relative mx-auto max-w-7xl">
                @include('partials.flash')

                @yield('content')
            </div>
        </main>

        @include('partials.rodape')
    </div>

    @include('partials.pilula')
    @include('partials.gaveta')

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
