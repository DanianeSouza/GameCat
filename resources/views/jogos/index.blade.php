@extends('layouts.dashboard')

@section('title', $estudio->nome)

@section('content')
    @php $ehAdmin = auth()->user()?->can('gerir-catalogo') ?? false; @endphp

    <div class="animate-fade-in space-y-6">
        <a href="{{ route('estudios.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar aos Estúdios
        </a>

        @php $fundo = $jogos->firstWhere('capa'); @endphp
        <div class="page-header isolate md:min-h-[14rem] md:items-end">
            {{-- Fundo: capa do primeiro jogo do estúdio, esbatida para a esquerda --}}
            @if ($fundo)
                <img src="{{ asset('storage/' . $fundo->capa) }}" alt="" decoding="async"
                    class="img-suave pointer-events-none absolute inset-y-0 right-0 -z-10 h-full w-full object-cover opacity-50 md:w-3/4 [mask-image:linear-gradient(to_left,black_30%,transparent)]">
                <div class="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-t from-card-solid via-card-solid/40 to-transparent"></div>
            @else
                <div class="pointer-events-none absolute top-0 right-0 h-64 w-64 translate-x-1/3 -translate-y-1/2 rounded-full bg-violet/10 blur-[80px]"></div>
            @endif
            <div class="relative z-10 flex items-center gap-5">
                @include('partials.avatar', [
                    'nome' => $estudio->nome,
                    'id' => $estudio->id,
                    'foto' => $estudio->logo,
                    'forma' => 'quadrado',
                    'classes' => 'h-16 w-16 text-2xl shadow-xl md:h-20 md:w-20 md:text-3xl',
                ])
                <div class="min-w-0">
                    <h1 class="page-title">{{ $estudio->nome }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
                        <span class="font-bold text-violet">{{ $jogos->count() }} {{ $jogos->count() == 1 ? 'jogo' : 'jogos' }}</span>
                        @if (! empty($estudio->localizacao))
                            <span class="flex items-center gap-1.5"><i data-lucide="map-pin" class="h-3.5 w-3.5"></i> {{ $estudio->localizacao }}</span>
                        @endif
                    </div>
                </div>
            </div>

            @if ($ehAdmin)
                <div class="relative z-10 flex flex-wrap gap-3">
                    <a href="{{ route('estudios.edit', $estudio->id) }}" class="btn-secondary">
                        <i data-lucide="square-pen" class="h-4 w-4"></i> Editar estúdio
                    </a>
                    <a href="{{ route('jogos.create', ['estudio_id' => $estudio->id]) }}" class="btn-primary">
                        <i data-lucide="plus" class="h-4 w-4"></i> Novo Jogo
                    </a>
                </div>
            @endif
        </div>

        <div class="table-card">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Lançamento</th>
                            <th>Género</th>
                            <th>PEGI</th>
                            @if ($ehAdmin)
                                <th class="text-right">Ações</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jogos as $jogo)
                            <tr class="group" data-jogo-id="{{ $jogo->id }}">
                                <td>
                                    <a href="{{ route('jogos.show', $jogo->id) }}" class="flex items-center gap-3">
                                        @include('partials.capa', [
                                            'imagem' => $jogo->capa,
                                            'nome' => $jogo->nome,
                                            'id' => $jogo->id,
                                            'decorativa' => true,
                                            'classes' => 'aspect-video h-11 shrink-0 rounded-lg border border-border transition-transform duration-300 group-hover:scale-105',
                                            'icone' => 'h-4 w-4',
                                        ])
                                        <span class="font-bold whitespace-nowrap text-foreground group-hover:text-cyan">{{ $jogo->nome }}</span>
                                    </a>
                                </td>
                                <td class="whitespace-nowrap text-muted-foreground">{{ \Carbon\Carbon::parse($jogo->data_lancamento)->format('d/m/Y') }}</td>
                                <td>
                                    @if ($jogo->genero)
                                        <span class="chip whitespace-nowrap">{{ $jogo->genero }}</span>
                                    @else
                                        <span class="text-muted-foreground">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($jogo->pegi)
                                        <span class="chip-pegi">{{ $jogo->pegi }}</span>
                                    @else
                                        <span class="text-muted-foreground">-</span>
                                    @endif
                                </td>
                                @if ($ehAdmin)
                                    <td class="text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <a href="{{ route('jogos.edit', $jogo->id) }}"
                                                class="rounded-lg p-2 text-muted-foreground hover:bg-cyan/10 hover:text-cyan"
                                                title="Editar {{ $jogo->nome }}" aria-label="Editar {{ $jogo->nome }}">
                                                <i data-lucide="square-pen" class="h-4 w-4"></i>
                                            </a>
                                            @if ($ehAdmin)
                                                <form action="{{ route('jogos.destroy', $jogo->id) }}" method="POST"
                                                    data-confirmar-envio="Tem a certeza?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="rounded-lg p-2 text-muted-foreground hover:bg-danger/10 hover:text-danger"
                                                        title="Apagar {{ $jogo->nome }}" aria-label="Apagar {{ $jogo->nome }}">
                                                        <i data-lucide="trash" class="h-4 w-4"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->check() ? 5 : 4 }}" class="py-10 text-center text-muted-foreground">
                                    Este estúdio ainda não tem jogos.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
