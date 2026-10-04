@extends('layouts.dashboard')

@section('title', 'Gestão de Utilizadores')

@section('content')
    @php
        $papeis = [
            \App\Models\User::USER_NORMAL => ['rotulo' => 'Normal', 'chip' => 'border-border bg-secondary/80 text-muted-foreground', 'opcao' => 'text-muted-foreground hover:bg-secondary hover:text-foreground'],
            \App\Models\User::USER_MODERATOR => ['rotulo' => 'Moderador', 'chip' => 'border-cyan/20 bg-cyan/10 text-cyan', 'opcao' => 'text-cyan hover:bg-cyan/10'],
            \App\Models\User::USER_ADMIN => ['rotulo' => 'Admin', 'chip' => 'border-primary/20 bg-primary/10 text-primary', 'opcao' => 'text-primary hover:bg-primary/10'],
        ];
    @endphp

    <div class="space-y-6">
        <div class="page-header page-header--compacto">
            <div>
                <h1 class="page-title">Gestão de <span class="texto-destaque">utilizadores</span></h1>
                <p class="page-subtitle">Papéis, suspensões e pedidos de apoio. As contas são criadas e editadas pelos próprios utilizadores.</p>
            </div>

            <div class="flex w-full flex-wrap items-center gap-3 sm:w-auto sm:flex-nowrap">
                {{-- Pesquisa no servidor (a lista é paginada, 50 por página) --}}
                <form action="{{ route('admin.users.index') }}" method="get" role="search" class="field-search w-full sm:w-64">
                    <i data-lucide="search"></i>
                    <label for="pesquisa-utilizadores" class="sr-only">Pesquisar utilizador</label>
                    <input id="pesquisa-utilizadores" type="search" name="search" value="{{ $pesquisa }}" placeholder="Pesquisar"
                        minlength="2" class="field-input" autocomplete="off">
                </form>
                <a href="{{ route('admin.users.export') }}" download class="btn-secondary h-10 px-4 py-0" title="Exportar CSV">
                    <i data-lucide="download" class="h-4 w-4"></i>
                    <span class="hidden sm:inline">Exportar CSV</span>
                </a>
            </div>
        </div>

        <div class="table-card-open">
            <div class="overflow-x-auto md:overflow-visible">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Papel</th>
                            <th>Estado</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="lista-utilizadores">
                        @foreach ($users as $u)
                            @php
                                // Email parcialmente escondido (minimização de dados, RGPD)
                                $emailMascarado = \App\Support\Mascara::email($u->email);
                                $papel = $papeis[$u->user_type] ?? $papeis[\App\Models\User::USER_NORMAL];
                                $ehProprio = $u->id == Auth::id();
                            @endphp
                            <tr @class(['opacity-60' => $u->anonimizado_em])>
                                <td>
                                    <a href="{{ route('users.perfil', $u->id) }}" class="group flex items-center gap-3">
                                        @include('partials.avatar', ['nome' => $u->name, 'id' => $u->id, 'foto' => $u->avatar, 'classes' => 'h-9 w-9 text-xs'])
                                        <span class="font-bold whitespace-nowrap text-foreground group-hover:text-primary">{{ $u->name }}</span>
                                        @if ($ehProprio)
                                            <span class="chip-muted">Tu</span>
                                        @endif
                                    </a>
                                </td>
                                <td class="font-mono text-xs whitespace-nowrap text-muted-foreground">{{ $emailMascarado }}</td>
                                <td>
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-bold {{ $papel['chip'] }}">{{ $papel['rotulo'] }}</span>
                                </td>
                                <td>
                                    @if ($u->anonimizado_em)
                                        <span class="chip-muted italic">Apagada</span>
                                    @elseif ($u->suspenso_em)
                                        <span class="inline-flex items-center gap-1.5 rounded-md border border-danger/30 bg-danger/10 px-2.5 py-1 text-xs font-bold text-danger"
                                            title="{{ $u->motivo_suspensao }}">
                                            <i data-lucide="lock" class="h-3 w-3"></i> Suspensa
                                        </span>
                                        <span class="mt-1 block max-w-48 truncate text-xs text-muted-foreground">{{ $u->motivo_suspensao }}</span>
                                    @else
                                        <span class="text-xs font-semibold text-muted-foreground">Ativa</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($ehProprio)
                                        <span class="text-xs text-muted-foreground" title="Não podes gerir a tua própria conta aqui">-</span>
                                    @elseif ($u->anonimizado_em)
                                        <span class="text-xs text-muted-foreground">-</span>
                                    @else
                                        <details data-dropdown class="relative inline-block text-left">
                                            <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-bold text-foreground transition-colors hover:border-primary/50 [&::-webkit-details-marker]:hidden">
                                                Ações <i data-lucide="chevron-down" class="h-3 w-3"></i>
                                                <span class="sr-only">para {{ $u->name }}</span>
                                            </summary>
                                            <div class="absolute right-0 z-20 mt-1 flex w-64 flex-col gap-1 rounded-xl border border-border bg-card-solid p-1.5 text-left shadow-xl">
                                                {{-- Papel --}}
                                                <p class="px-2 pt-1 text-[11px] font-semibold text-muted-foreground">Papel</p>
                                                <form action="{{ route('admin.users.updateRole', $u->id) }}" method="POST" class="flex gap-1"
                                                    data-confirmar-envio="Confirmas a alteração do papel de {{ $u->name }}?">
                                                    @csrf
                                                    @method('PUT')
                                                    @foreach ([\App\Models\User::USER_NORMAL, \App\Models\User::USER_MODERATOR, \App\Models\User::USER_ADMIN] as $valor)
                                                        <button type="submit" name="user_type" value="{{ $valor }}"
                                                            class="flex flex-1 items-center justify-center gap-1 rounded-lg px-2 py-1.5 text-xs font-bold transition-colors disabled:cursor-default disabled:opacity-50 {{ $papeis[$valor]['opcao'] }}"
                                                            @disabled($u->user_type == $valor)>
                                                            @if ($u->user_type == $valor)<i data-lucide="check" class="h-3 w-3"></i>@endif
                                                            {{ $papeis[$valor]['rotulo'] }}
                                                        </button>
                                                    @endforeach
                                                </form>

                                                @can('gerir-utilizador', $u)
                                                    <div class="my-1 h-px bg-border"></div>
                                                    <p class="px-2 text-[11px] font-semibold text-muted-foreground">Apoio</p>
                                                    <form action="{{ route('admin.users.linkPassword', $u->id) }}" method="POST"
                                                        data-confirmar-envio="Enviar a {{ $u->name }} um email com o link para repor a password?">
                                                        @csrf
                                                        <button type="submit" class="menu-conta__item w-full text-xs">
                                                            <i data-lucide="key-round" class="h-4 w-4"></i> Enviar link de password
                                                        </button>
                                                    </form>
                                                    @if ($u->two_factor_confirmed_at)
                                                        <form action="{{ route('admin.users.desativar2fa', $u->id) }}" method="POST"
                                                            data-confirmar-envio="Desativar o 2FA de {{ $u->name }}? Faz isto só se a pessoa perdeu o acesso à app de autenticação.">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="menu-conta__item w-full text-xs">
                                                                <i data-lucide="shield-x" class="h-4 w-4"></i> Desativar 2FA
                                                            </button>
                                                        </form>
                                                    @endif

                                                    <div class="my-1 h-px bg-border"></div>
                                                    <p class="px-2 text-[11px] font-semibold text-muted-foreground">Conta</p>
                                                    @if ($u->suspenso_em)
                                                        <form action="{{ route('admin.users.reativar', $u->id) }}" method="POST"
                                                            data-confirmar-envio="Reativar a conta de {{ $u->name }}?">
                                                            @csrf
                                                            <button type="submit" class="menu-conta__item w-full text-xs">
                                                                <i data-lucide="lock-open" class="h-4 w-4"></i> Reativar conta
                                                            </button>
                                                        </form>
                                                    @else
                                                        <form action="{{ route('admin.users.suspender', $u->id) }}" method="POST" class="space-y-1.5 px-1 pb-1"
                                                            data-confirmar-envio="Suspender a conta de {{ $u->name }}? A pessoa deixa de conseguir entrar.">
                                                            @csrf
                                                            <label for="motivo-{{ $u->id }}" class="sr-only">Motivo da suspensão de {{ $u->name }}</label>
                                                            <input id="motivo-{{ $u->id }}" name="motivo" required minlength="5" maxlength="255"
                                                                placeholder="Motivo (a pessoa vai vê-lo)" class="field-input h-8 py-0 text-xs">
                                                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg border border-danger/30 py-1.5 text-xs font-bold text-danger hover:bg-danger/10">
                                                                <i data-lucide="lock" class="h-3.5 w-3.5"></i> Suspender conta
                                                            </button>
                                                        </form>
                                                    @endif
                                                    <form action="{{ route('admin.users.anonimizar', $u->id) }}" method="POST"
                                                        data-confirmar-envio="Apagar a conta de {{ $u->name }} a pedido da pessoa? Nome, email, foto, favoritos e seguidores saem para sempre; as reviews ficam como &quot;Utilizador removido&quot;.">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="menu-conta__item w-full text-xs text-danger hover:bg-danger/10 hover:text-danger">
                                                            <i data-lucide="trash" class="h-4 w-4"></i> Apagar conta (a pedido)
                                                        </button>
                                                    </form>
                                                @else
                                                    <p class="px-2 pt-1 pb-1.5 text-[11px] text-muted-foreground">Para suspender ou apagar um administrador, muda-lhe primeiro o papel.</p>
                                                @endcan
                                            </div>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->isEmpty())
                <p class="px-6 py-10 text-center text-sm text-muted-foreground">Nenhum utilizador corresponde à pesquisa.</p>
            @endif
        </div>

        <div class="flex flex-col items-center gap-2">
            <p class="text-sm text-muted-foreground">@contar($users->total(), 'conta')</p>
            {{ $users->links('pagination::catalogo') }}
        </div>
    </div>
@endsection
