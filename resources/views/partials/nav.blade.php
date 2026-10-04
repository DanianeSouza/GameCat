{{--
    Links de navegação, partilhados pela barra lateral (desktop) e pelo
    menu mobile. $mobile = true usa alvos de toque maiores.
--}}
@php
    $mobile = $mobile ?? false;
    $utilizador = auth()->user();
    // Permissões vêm dos Gates (PermissoesServiceProvider)
    $ehAdmin = $utilizador?->can('gerir-catalogo') ?? false;
    $podeModerar = $utilizador?->can('moderar') ?? false;
    $tamanho = $mobile ? 'px-4 py-3.5 text-base' : '';

    $catalogo = $utilizador
        ? [
            ['nome' => 'Dashboard', 'rota' => 'dashboard', 'ativo' => request()->routeIs('dashboard'), 'icone' => 'layout-dashboard'],
            ['nome' => 'Jogos', 'rota' => 'jogos.index', 'ativo' => request()->routeIs('jogos.*'), 'icone' => 'gamepad-2'],
            ['nome' => 'Plataformas', 'rota' => 'plataformas.index', 'ativo' => request()->routeIs('plataformas.*'), 'icone' => 'layers'],
            ['nome' => 'Estúdios', 'rota' => 'estudios.index', 'ativo' => request()->routeIs('estudios.*'), 'icone' => 'building'],
            ['nome' => 'Editoras', 'rota' => 'editoras.index', 'ativo' => request()->routeIs('editoras.*'), 'icone' => 'briefcase'],
            ['nome' => 'Estatísticas', 'rota' => 'estatisticas', 'ativo' => request()->routeIs('estatisticas'), 'icone' => 'chart-column'],
            ['nome' => 'Zona de descanso', 'rota' => 'descanso', 'ativo' => request()->routeIs('descanso'), 'icone' => 'coffee'],
        ]
        : [
            ['nome' => 'Início', 'rota' => 'home', 'ativo' => request()->routeIs('home'), 'icone' => 'house'],
            ['nome' => 'Jogos', 'rota' => 'jogos.index', 'ativo' => request()->routeIs('jogos.*'), 'icone' => 'gamepad-2'],
            ['nome' => 'Plataformas', 'rota' => 'plataformas.index', 'ativo' => request()->routeIs('plataformas.*'), 'icone' => 'layers'],
            ['nome' => 'Estúdios', 'rota' => 'estudios.index', 'ativo' => request()->routeIs('estudios.*'), 'icone' => 'building'],
            ['nome' => 'Editoras', 'rota' => 'editoras.index', 'ativo' => request()->routeIs('editoras.*'), 'icone' => 'briefcase'],
            // Estatísticas só para membros; os visitantes têm a zona de descanso (versão curta)
            ['nome' => 'Zona de descanso', 'rota' => 'descanso', 'ativo' => request()->routeIs('descanso'), 'icone' => 'coffee'],
        ];

    $administracao = [];
    if ($ehAdmin) {
        $administracao[] = ['nome' => 'Utilizadores', 'rota' => 'admin.users.index', 'ativo' => request()->routeIs('admin.users.*'), 'icone' => 'users'];
    }
    if ($podeModerar) {
        // $totalDenunciasPendentes vem do View Composer em AppServiceProvider
        $administracao[] = ['nome' => 'Denúncias', 'rota' => 'admin.denuncias.index', 'ativo' => request()->routeIs('admin.denuncias.*'), 'icone' => 'shield-alert', 'badge' => $totalDenunciasPendentes ?? 0];
    }
    if ($ehAdmin) {
        $administracao[] = ['nome' => 'Auditoria', 'rota' => 'admin.auditoria.index', 'ativo' => request()->routeIs('admin.auditoria.*'), 'icone' => 'file-code'];
    }
@endphp

<p class="nav-section text-muted-foreground">Catálogo</p>
<nav class="mb-8 flex flex-col gap-1.5" aria-label="Catálogo">
    @foreach ($catalogo as $link)
        <a href="{{ route($link['rota']) }}" @class(['nav-link group', $tamanho, 'is-active' => $link['ativo']])
            @if ($link['ativo']) aria-current="page" @endif>
            <span class="flex items-center gap-3">
                <i data-lucide="{{ $link['icone'] }}"></i>
                {{ $link['nome'] }}
            </span>
        </a>
    @endforeach

    @if ($mobile && $utilizador)
        <a href="{{ route('profile.edit') }}" @class(['nav-link group', $tamanho, 'is-active' => request()->routeIs('profile.edit')])>
            <span class="flex items-center gap-3">
                <i data-lucide="settings"></i>
                O Meu Perfil
            </span>
        </a>
    @endif
</nav>

@if (count($administracao))
    <p class="nav-section flex items-center gap-2 text-gold">
        <i data-lucide="settings" class="h-3 w-3"></i> Administração
    </p>
    <nav class="mb-8 flex flex-col gap-1.5" aria-label="Administração">
        @foreach ($administracao as $link)
            <a href="{{ route($link['rota']) }}" @class(['nav-link nav-link-admin group', $tamanho, 'is-active' => $link['ativo']])
                @if ($link['ativo']) aria-current="page" @endif>
                <span class="flex items-center gap-3">
                    <i data-lucide="{{ $link['icone'] }}"></i>
                    {{ $link['nome'] }}
                </span>
                @if (! empty($link['badge']))
                    <span class="badge-count" aria-label="{{ $link['badge'] }} pendentes">{{ $link['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>
@endif
