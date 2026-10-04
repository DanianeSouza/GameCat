@extends('layouts.dashboard')

@section('title', 'Plataformas')

{{-- Secções do catálogo: Mobile, PC e Consolas, cada família num cartão com capas --}}
@section('content')
    @php $porSeccao = $familias->groupBy('seccao'); @endphp

    <div class="space-y-10">
        <header class="page-header">
            {{-- Ícones das plataformas a girar à volta do catálogo (resources/js/cenas/orbitas.js) --}}
            @include('partials.animacao', [
                'nome' => 'orbitas',
                'classes' => 'absolute inset-y-0 right-0 hidden w-3/5 md:block [mask-image:linear-gradient(to_left,black_55%,transparent)]',
            ])
            <div class="relative z-10">
                <h1 class="page-title">Joga <span class="texto-destaque">onde quiseres</span></h1>
                <p class="page-subtitle">Explora o catálogo por plataforma: telemóvel, computador ou consola.</p>
            </div>
            <div class="relative z-10 flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-center">
                <form action="{{ route('plataformas.index') }}" method="get" class="field-search w-full sm:w-72" role="search">
                    <i data-lucide="search"></i>
                    <label for="pesquisa-plataformas" class="sr-only">Pesquisar plataformas</label>
                    <input id="pesquisa-plataformas" type="search" name="search" value="{{ $pesquisa }}"
                        placeholder="Pesquisar" class="field-input" minlength="2" autocomplete="off" data-sugestoes="plataformas"
                        title="Escreve pelo menos 2 letras">
                </form>
                @can('gerir-catalogo')
                    <a href="{{ route('plataformas.create') }}" class="btn-primary h-10 shrink-0 py-0">
                        <i data-lucide="plus" class="h-4 w-4"></i> Nova plataforma
                    </a>
                @endcan
            </div>
        </header>

        {{-- Resultados da pesquisa: as plataformas concretas (PS5, Switch...) que levam à grelha filtrada --}}
        @if ($encontradas !== null)
            <section class="space-y-3" aria-labelledby="titulo-encontradas">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 id="titulo-encontradas" class="section-title">
                        {{ $encontradas->count() }} {{ $encontradas->count() == 1 ? 'plataforma' : 'plataformas' }} para «{{ $pesquisa }}»
                    </h2>
                    <a href="{{ route('plataformas.index') }}" class="link-muted"><i data-lucide="x" class="h-3.5 w-3.5"></i> Limpar</a>
                </div>
                @if ($encontradas->isNotEmpty())
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($encontradas as $plataforma)
                            <li>
                                <a href="{{ route('plataformas.show', [$plataforma->familia, 'plataforma' => $plataforma->slug]) }}"
                                    class="chip px-3 py-1.5 hover:border-primary/50 hover:text-foreground">
                                    {{ $plataforma->nome }}
                                    <span class="text-muted-foreground">· {{ \App\Support\Plataformas::nome($plataforma->familia) }} · {{ $plataforma->total }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="empty-state"><i data-lucide="search-x" class="h-6 w-6"></i> Nenhuma plataforma com esse nome.</p>
                @endif
            </section>
        @endif

        @forelse (\App\Support\Plataformas::SECCOES as $seccao => $nomeSeccao)
            @continue(! $porSeccao->has($seccao))
            <section class="space-y-4" aria-labelledby="seccao-{{ $seccao }}">
                <h2 id="seccao-{{ $seccao }}" class="section-title">{{ $nomeSeccao }}</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($porSeccao[$seccao] as $familia)
                        <a href="{{ route('plataformas.show', $familia->familia) }}"
                            class="cartao-jogo group relative flex flex-col overflow-hidden rounded-2xl border border-border bg-card-solid">
                            @include('partials.mosaico-capas', ['capas' => $familia->capas, 'classes' => 'h-36'])
                            <span class="relative -mt-8 flex items-end justify-between gap-3 px-5 pb-5">
                                <span>
                                    <span class="flex items-center gap-2 font-display text-2xl font-bold text-foreground group-hover:text-primary">
                                        <i data-lucide="{{ $familia->icone }}" class="h-5 w-5 text-primary"></i> {{ $familia->nome }}
                                    </span>
                                    <span class="mt-1 block text-sm text-muted-foreground">{{ $familia->total }} {{ $familia->total == 1 ? 'jogo' : 'jogos' }}</span>
                                </span>
                                <i data-lucide="arrow-right" class="h-5 w-5 text-muted-foreground transition-transform group-hover:translate-x-1 group-hover:text-primary"></i>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
        @endforelse

        @if ($familias->isEmpty() && $encontradas === null)
            <p class="empty-state">
                <i data-lucide="gamepad-2" class="h-6 w-6"></i>
                Ainda não há jogos no catálogo. Importa-os com <code>php artisan jogos:importar</code>.
            </p>
        @endif
    </div>
@endsection
