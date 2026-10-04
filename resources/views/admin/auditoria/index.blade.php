@extends('layouts.dashboard')

@section('title', 'Registo de Auditoria')

@section('content')
    @php
        // Cor da etiqueta conforme o tipo de ação (criado / atualizado / apagado...)
        $estiloAcao = function (string $acao) {
            return match (true) {
                str_contains($acao, 'criad') || str_contains($acao, 'adicion') => 'border-primary/20 bg-primary/10 text-primary',
                str_contains($acao, 'apagad') || str_contains($acao, 'remov') || str_contains($acao, 'elimin') => 'border-danger/20 bg-danger/10 text-danger',
                str_contains($acao, 'atualiz') || str_contains($acao, 'alterad') || str_contains($acao, 'edit') => 'border-cyan/20 bg-cyan/10 text-cyan',
                default => 'border-border bg-secondary text-muted-foreground',
            };
        };
    @endphp

    <div class="animate-fade-in space-y-6">
        <div>
            <h1 class="page-title text-3xl md:text-3xl">Registo de <span class="text-cyan">Auditoria</span></h1>
            <p class="page-subtitle">Histórico completo de ações administrativas e de moderação.</p>
        </div>

        <div class="table-card">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Utilizador</th>
                            <th>Ação</th>
                            <th class="w-full">Detalhes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($registos as $registo)
                            <tr>
                                <td class="font-mono text-xs whitespace-nowrap text-muted-foreground">
                                    <time datetime="{{ $registo->created_at }}">{{ \Carbon\Carbon::parse($registo->created_at)->format('d/m/Y H:i') }}</time>
                                </td>
                                <td class="font-bold whitespace-nowrap text-foreground">{{ $registo->utilizador_nome ?? 'Sistema' }}</td>
                                <td>
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 font-mono text-[10px] font-bold whitespace-nowrap {{ $estiloAcao($registo->acao) }}">{{ $registo->acao }}</span>
                                </td>
                                <td class="font-mono text-xs text-muted-foreground">{{ $registo->detalhes }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-muted-foreground">Ainda não há nenhum registo de auditoria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $registos->links('pagination::catalogo') }}
    </div>
@endsection
