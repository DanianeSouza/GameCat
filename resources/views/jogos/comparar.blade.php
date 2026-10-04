@extends('layouts.dashboard')

@section('title', 'Comparar Jogos')

@section('content')
    <div class="animate-fade-in space-y-6">
        <a href="{{ route('jogos.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar ao Catálogo
        </a>

        <div class="page-header">
            <div>
                <h1 class="page-title text-3xl md:text-3xl">Comparar <span class="text-cyan">Jogos</span></h1>
                <p class="page-subtitle">Comparação lado a lado dos jogos selecionados (até 4).</p>
            </div>
        </div>

        @if ($jogosComparar->count() < 2)
            <div class="empty-state">
                <i data-lucide="git-compare" class="h-6 w-6"></i>
                <p>
                    Seleciona pelo menos 2 jogos na <a href="{{ route('jogos.index') }}" class="link">lista de jogos</a>
                    e carrega em "Comparar selecionados".
                </p>
            </div>
        @else
            @php
                $linhas = [
                    'Estúdio' => fn ($j) => e($j->estudio_nome),
                    'Lançamento' => fn ($j) => \Carbon\Carbon::parse($j->data_lancamento)->format('d/m/Y'),
                    'Género' => fn ($j) => $j->genero ? '<span class="chip">' . e($j->genero) . '</span>' : '<span class="text-muted-foreground">-</span>',
                    'Plataformas' => fn ($j) => e($j->plataformas->pluck('nome')->implode(', ') ?: '-'),
                    'PEGI' => fn ($j) => $j->pegi ? '<span class="chip-pegi">' . e($j->pegi) . '</span>' : '<span class="text-muted-foreground">-</span>',
                    'Média de Reviews' => fn ($j) => $j->mediaRating
                        ? '<span class="font-bold text-gold tabular-nums">' . number_format($j->mediaRating, 1) . ' / 5</span>'
                        : '<span class="text-xs text-muted-foreground">Sem reviews</span>',
                ];
            @endphp
            <div class="table-card">
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="w-40"><span class="sr-only">Característica</span></th>
                                @foreach ($jogosComparar as $jogo)
                                    <th class="min-w-48 normal-case tracking-normal">
                                        <a href="{{ route('jogos.show', $jogo->id) }}" data-jogo-id="{{ $jogo->id }}" class="group flex items-center gap-3">
                                            @include('partials.capa', [
                                                'imagem' => $jogo->capa,
                                                'nome' => $jogo->nome,
                                                'id' => $jogo->id,
                                                'decorativa' => true,
                                                'classes' => 'h-12 w-12 shrink-0 rounded-lg border border-border',
                                                'icone' => 'h-4 w-4',
                                            ])
                                            <span class="font-display text-sm font-bold text-foreground group-hover:text-cyan">{{ $jogo->nome }}</span>
                                        </a>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($linhas as $rotulo => $valor)
                                <tr>
                                    <td class="text-xs font-bold tracking-wider whitespace-nowrap text-muted-foreground uppercase">{{ $rotulo }}</td>
                                    @foreach ($jogosComparar as $jogo)
                                        <td>{!! $valor($jogo) !!}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
