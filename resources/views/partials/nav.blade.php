{{--
    Links de navegação, partilhados pela barra lateral (desktop), pelo menu
    mobile e pela gaveta. $mobile = true usa alvos de toque maiores.
--}}
@php
    $mobile = $mobile ?? false;
    $utilizador = auth()->user();
    $tamanho = $mobile ? 'px-4 py-3.5 text-base' : '';
    // Lista de links num só sítio (App\Support\Navegacao); as permissões vêm dos Gates.
    // $totalDenunciasPendentes vem do View Composer em AppServiceProvider
    $catalogo = \App\Support\Navegacao::catalogo($utilizador);
    $administracao = \App\Support\Navegacao::administracao($utilizador, $totalDenunciasPendentes ?? 0);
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
