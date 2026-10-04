{{--
    Barra de topo (computador): onde estás, pesquisa e a tua conta.
    Em ecrãs pequenos é substituída pelo cabeçalho mobile (layouts/dashboard).
--}}
@php
    $utilizador = auth()->user();
    // Secção atual, para o "onde estou" (a partir do nome da rota)
    $seccoes = [
        'home' => 'Início', 'dashboard' => 'Dashboard', 'jogos.' => 'Jogos', 'plataformas.' => 'Plataformas',
        'estudios.' => 'Estúdios', 'editoras.' => 'Editoras', 'estatisticas' => 'Estatísticas', 'descanso' => 'Zona de descanso',
        'profile.' => 'O meu perfil', 'users.' => 'Comunidade', 'admin.' => 'Gestão', 'termos' => 'Termos', 'privacidade' => 'Privacidade',
    ];
    $seccaoAtual = collect($seccoes)->first(fn ($nome, $rota) => str_ends_with($rota, '.') ? request()->routeIs($rota . '*') : request()->routeIs($rota));
    $pagina = trim($__env->yieldContent('title'));
@endphp
<div class="barra-topo sticky top-0 z-30 hidden h-16 items-center gap-6 border-b border-border/60 bg-background/70 px-10 backdrop-blur-xl lg:flex">
    {{-- Onde estou: secção › página --}}
    <nav aria-label="Localização" class="min-w-0 flex-1">
        <ol class="flex items-center gap-2 text-sm">
            <li class="font-semibold text-foreground">{{ $seccaoAtual ?? config('app.name') }}</li>
            @if ($pagina !== '' && mb_strtolower($pagina) !== mb_strtolower((string) $seccaoAtual))
                <li aria-hidden="true" class="text-muted-foreground/60"><i data-lucide="chevron-right" class="h-4 w-4"></i></li>
                <li class="truncate text-muted-foreground" aria-current="page">{{ $pagina }}</li>
            @endif
        </ol>
    </nav>

    <button type="button" data-pesquisa-abrir aria-haspopup="dialog" aria-controls="pesquisa-rapida"
        class="flex w-80 items-center gap-3 rounded-xl border border-border bg-secondary/40 px-3 py-2 text-sm text-muted-foreground transition-colors hover:border-primary/40 hover:text-foreground">
        <i data-lucide="search" class="h-4 w-4"></i>
        <span class="flex-1 text-left">Pesquisar jogos e estúdios...</span>
        <kbd class="tecla">Ctrl K</kbd>
    </button>

    @auth
        <details data-dropdown class="relative">
            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl py-1 pr-2 pl-1 hover:bg-secondary/60">
                @include('partials.avatar', [
                    'nome' => $utilizador->name,
                    'id' => $utilizador->id,
                    'foto' => $utilizador->avatar ?? null,
                    'classes' => 'h-9 w-9 text-sm ring-2 ring-primary/40',
                ])
                <span class="hidden flex-col text-left leading-tight xl:flex">
                    <span class="max-w-36 truncate text-sm font-semibold text-foreground">{{ $utilizador->name }}</span>
                    <span class="text-xs text-muted-foreground">{{ $utilizador->rotuloPapel() }}</span>
                </span>
                <i data-lucide="chevron-down" class="h-4 w-4 text-muted-foreground"></i>
                <span class="sr-only">Menu da conta</span>
            </summary>
            <div class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-2xl border border-border bg-card-solid p-1.5 shadow-2xl">
                <a href="{{ route('dashboard') }}" class="menu-conta__item"><i data-lucide="layout-dashboard" class="h-4 w-4"></i> Dashboard</a>
                <a href="{{ route('users.perfil', $utilizador->id) }}" class="menu-conta__item"><i data-lucide="user-round" class="h-4 w-4"></i> Perfil público</a>
                <a href="{{ route('profile.edit') }}" class="menu-conta__item"><i data-lucide="settings" class="h-4 w-4"></i> Definições da conta</a>
                <div class="my-1 h-px bg-border"></div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="menu-conta__item w-full text-danger hover:bg-danger/10 hover:text-danger">
                        <i data-lucide="log-out" class="h-4 w-4"></i> Terminar sessão
                    </button>
                </form>
            </div>
        </details>
    @else
        <div class="flex items-center gap-2">
            <a href="{{ route('login') }}" class="btn-ghost h-9 py-0"><i data-lucide="log-in" class="h-4 w-4"></i> Entrar</a>
            <a href="{{ route('register') }}" class="btn-primary h-9 py-0">Criar conta</a>
        </div>
    @endauth
</div>
