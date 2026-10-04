{{--
    Menu da conta (avatar + nome) ou, sem sessão, Entrar / Criar conta.
    Usado na barra de topo e no cabeçalho das outras formas de navegação.
    $compacta = true: só o avatar (sem nome e papel), para cabeçalhos estreitos.
--}}
@php
    $utilizador = auth()->user();
    $compacta = $compacta ?? false;
@endphp
@auth
    <details data-dropdown class="relative">
        <summary class="flex cursor-pointer list-none items-center gap-3 rounded-xl py-1 pr-2 pl-1 hover:bg-secondary/60">
            @include('partials.avatar', [
                'nome' => $utilizador->name,
                'id' => $utilizador->id,
                'foto' => $utilizador->avatar ?? null,
                'classes' => 'h-9 w-9 text-sm ring-2 ring-primary/40',
            ])
            <span @class(['hidden flex-col text-left leading-tight', 'xl:flex' => ! $compacta])>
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
