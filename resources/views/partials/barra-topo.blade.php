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
        <span class="flex-1 text-left">Pesquisar jogos e estúdios…</span>
        <kbd class="tecla">Ctrl K</kbd>
    </button>

    @include('partials.conta')
</div>
