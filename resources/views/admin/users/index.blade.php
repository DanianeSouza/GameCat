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

    <div class="animate-fade-in space-y-6">
        <div class="page-header">
            <div>
                <h1 class="page-title text-3xl md:text-3xl">Gestão de <span class="text-primary">Utilizadores</span></h1>
                <p class="page-subtitle">Administra contas, altera privilégios e exporta os dados.</p>
            </div>

            <div class="flex w-full flex-wrap items-center gap-3 sm:w-auto sm:flex-nowrap">
                <div class="field-search w-full sm:w-64">
                    <i data-lucide="search"></i>
                    <label for="pesquisa-utilizadores" class="sr-only">Pesquisar utilizador</label>
                    <input id="pesquisa-utilizadores" type="search" placeholder="Pesquisar utilizador..." class="field-input"
                        data-filter-rows="#lista-utilizadores" data-filter-empty="#sem-utilizadores" autocomplete="off">
                </div>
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
                            <tr data-filter-text="{{ $u->name }} {{ $papel['rotulo'] }}">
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
                                <td class="text-right">
                                    @if ($ehProprio)
                                        <span class="text-xs text-muted-foreground" title="Não podes alterar o teu próprio papel">-</span>
                                    @else
                                        <details data-dropdown class="relative inline-block text-left">
                                            <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-bold text-foreground transition-colors hover:border-primary/50 [&::-webkit-details-marker]:hidden">
                                                Alterar Papel <i data-lucide="chevron-down" class="h-3 w-3"></i>
                                            </summary>
                                            <form action="{{ route('admin.users.updateRole', $u->id) }}" method="POST"
                                                class="absolute right-0 z-20 mt-1 flex w-36 flex-col rounded-xl border border-border bg-card-solid p-1 shadow-xl"
                                                data-confirmar-envio="Confirmas a alteração do papel de {{ $u->name }}?">
                                                @csrf
                                                @method('PUT')
                                                @foreach ([\App\Models\User::USER_NORMAL, \App\Models\User::USER_MODERATOR, \App\Models\User::USER_ADMIN] as $valor)
                                                    <button type="submit" name="user_type" value="{{ $valor }}"
                                                        class="flex items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-bold transition-colors disabled:cursor-default disabled:opacity-50 {{ $papeis[$valor]['opcao'] }}"
                                                        @disabled($u->user_type == $valor)>
                                                        {{ $papeis[$valor]['rotulo'] }}
                                                        @if ($u->user_type == $valor)
                                                            <i data-lucide="check" class="h-3 w-3"></i>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p id="sem-utilizadores" class="px-6 py-10 text-center text-sm text-muted-foreground" hidden>Nenhum utilizador corresponde à pesquisa.</p>
        </div>
    </div>
@endsection
