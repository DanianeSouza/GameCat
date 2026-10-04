<!DOCTYPE html>
<html lang="pt-pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a0e17">
    <title>Xbox CRM</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body class="app-shell-body">
    @include('partials.boot-loader')

    <div class="app-shell">
        <aside class="app-sidebar">
            <a href="{{ route('home') }}" class="sidebar-brand">
                <span class="brand-mark"><span class="icon-shape icon-square"></span></span>
                <span><span class="brand-xbox">Xbox</span> <span class="brand-crm">CRM</span></span>
            </a>

            <nav class="sidebar-nav">
                @auth
                    <span class="sidebar-section-label">Catálogo</span>
                    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <span class="icon-shape icon-square icon-green"></span>
                        Dashboard
                    </a>
                    <a href="{{ route('estudios.index') }}"
                        class="sidebar-link {{ request()->routeIs('estudios.*') ? 'active' : '' }}">
                        <span class="icon-shape icon-circle-outline icon-violet"></span>
                        Estúdios
                    </a>
                    <a href="{{ route('jogos.index') }}"
                        class="sidebar-link {{ request()->routeIs('jogos.*') ? 'active' : '' }}">
                        <span class="icon-shape icon-triangle icon-cyan"></span>
                        Jogos
                    </a>
                    <a href="{{ route('profile.edit') }}" class="sidebar-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
                        <span class="icon-shape icon-dots icon-green"></span>
                        Perfil
                    </a>

                    @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN || Auth::user()->user_type == \App\Models\User::USER_MODERATOR)
                        <span class="sidebar-section-label">Administração</span>
                        @if (Auth::user()->user_type == \App\Models\User::USER_ADMIN)
                            <a href="{{ route('admin.users.index') }}"
                                class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                <span class="icon-shape icon-circle-outline icon-violet"></span>
                                Utilizadores
                            </a>
                            <a href="{{ route('admin.auditoria.index') }}"
                                class="sidebar-link {{ request()->routeIs('admin.auditoria.*') ? 'active' : '' }}">
                                <span class="icon-shape icon-circle-outline icon-cyan"></span>
                                Auditoria
                            </a>
                        @endif
                        @php
                            $totalDenunciasPendentes = \Illuminate\Support\Facades\Cache::remember('sidebar.denuncias_pendentes', 60, function () {
                                return \Illuminate\Support\Facades\DB::table('denuncias')->distinct('review_id')->count('review_id');
                            });
                        @endphp
                        <a href="{{ route('admin.denuncias.index') }}"
                            class="sidebar-link {{ request()->routeIs('admin.denuncias.*') ? 'active' : '' }}">
                            <span class="icon-shape icon-circle-outline icon-gold"></span>
                            Denúncias
                            @if($totalDenunciasPendentes > 0)
                                <span class="sidebar-badge">{{ $totalDenunciasPendentes }}</span>
                            @endif
                        </a>
                    @endif

                    <a href="{{ route('termos') }}" class="sidebar-link {{ request()->routeIs('termos') ? 'active' : '' }}">
                        <span class="icon-shape icon-dot icon-violet"></span>
                        Termos &amp; Privacidade
                    </a>
                @else
                    <span class="sidebar-section-label">Catálogo</span>
                    <a href="{{ route('home') }}" class="sidebar-link {{ request()->routeIs('home') ? 'active' : '' }}">
                        <span class="icon-shape icon-square icon-green"></span>
                        Home
                    </a>
                    <a href="{{ route('estudios.index') }}"
                        class="sidebar-link {{ request()->routeIs('estudios.*') ? 'active' : '' }}">
                        <span class="icon-shape icon-circle-outline icon-violet"></span>
                        Estúdios
                    </a>
                    <a href="{{ route('jogos.index') }}"
                        class="sidebar-link {{ request()->routeIs('jogos.*') ? 'active' : '' }}">
                        <span class="icon-shape icon-triangle icon-cyan"></span>
                        Jogos
                    </a>
                    <a href="{{ route('login') }}" class="sidebar-link {{ request()->routeIs('login') ? 'active' : '' }}">
                        <span class="icon-shape icon-dots icon-green"></span>
                        Login
                    </a>
                    <a href="{{ route('register') }}" class="sidebar-link sidebar-link-cta">
                        Registar
                    </a>
                    <a href="{{ route('termos') }}" class="sidebar-link {{ request()->routeIs('termos') ? 'active' : '' }}">
                        <span class="icon-shape icon-dot icon-violet"></span>
                        Termos &amp; Privacidade
                    </a>
                @endauth
            </nav>

            @auth
                <a href="{{ route('profile.edit') }}" class="sidebar-profile">
                    <span class="sidebar-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                    <span class="sidebar-profile-info">
                        <span class="sidebar-profile-name">{{ Auth::user()->name }}</span>
                        <span class="sidebar-profile-role">
                            @if(Auth::user()->user_type == \App\Models\User::USER_ADMIN) Administrador
                            @elseif(Auth::user()->user_type == \App\Models\User::USER_MODERATOR) Moderador
                            @else Utilizador @endif
                        </span>
                    </span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="sidebar-logout">
                    @csrf
                    <button type="submit">
                        <span class="icon-shape icon-dot icon-green"></span>
                        Sair
                    </button>
                </form>
            @endauth
        </aside>

        <div class="app-content">
            <main class="app-main">
                @if (session('message'))
                    <div class="alert alert-success">{{ session('message') }}</div>
                @endif

                @yield('content')
            </main>

            <footer class="site-footer">
                <div class="site-footer-inner">
                    <span>Feito por Daniane Souza, todos os direitos reservados 2026.</span>
                    <a href="{{ route('termos') }}">Termos &amp; Privacidade</a>
                </div>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Regista o service worker para o site poder ser instalado (PWA)
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset('sw.js') }}');
            });
        }
    </script>
    @viteReactRefresh
    @vite(['resources/js/react/boot-loader.jsx'])

    {{-- Ponto de extensão para scripts específicos de uma página (ex.: gráficos com Chart.js) --}}
    @stack('scripts')
</body>

</html>
