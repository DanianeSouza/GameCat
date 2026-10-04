@extends('layouts.dashboard')

@section('title', 'Zona de descanso')

{{--
    Zona de descanso: jogos e brinquedos para fazer uma pausa.
    Cada atividade é uma cena em <canvas> (resources/js/cenas). Só a
    atividade escolhida fica montada (as outras estão escondidas e o
    animacoes.js desmonta-as), para poupar o computador.
    Visitantes: só o "Lago de luz"; as outras pedem sessão iniciada.
    Gato corredor e Mira têm ranking entre utilizadores (ranking.js).
--}}
@section('content')
    @php
        $membro = auth()->check();
        $atividades = [
            ['id' => 'lago', 'nome' => 'Lago de luz', 'icone' => 'droplets', 'publica' => true,
                'dica' => 'Passa o rato ou o dedo pela água. Clica para deixar cair uma gota.'],
            ['id' => 'corredor', 'nome' => 'Gato corredor', 'icone' => 'cat', 'publica' => false, 'ranking' => true,
                'dica' => 'Espaço, ↑ ou W saltam · ↓ ou S abaixam (para passar debaixo dos drones). Fica mais difícil a cada nível.',
                'props' => ['progressivo' => true]],
            ['id' => 'mira', 'nome' => 'Mira', 'icone' => 'crosshair', 'publica' => false, 'ranking' => true,
                'dica' => '30 segundos para acertar no máximo de alvos. O centro vale mais e acertos seguidos dão combo.',
                'props' => ['ranking' => true]],
            ['id' => 'pong', 'nome' => 'Pong a dois', 'icone' => 'swords', 'publica' => false,
                'dica' => 'Duelo no mesmo teclado: W/S contra ↑/↓. Também dá para jogar contra o computador.'],
            ['id' => 'bolhas', 'nome' => 'Plástico de bolhas', 'icone' => 'circle-dot', 'publica' => false,
                'dica' => 'Rebenta as bolhas. Mantém carregado e arrasta para rebentar várias.'],
            ['id' => 'caleidoscopio', 'nome' => 'Caleidoscópio', 'icone' => 'flower-2', 'publica' => false,
                'dica' => 'Arrasta para desenhar: o traço repete-se em espelho e toca notas. Duplo clique limpa.'],
        ];
    @endphp

    <div class="animate-fade-in space-y-8">
        <header class="page-header">
            {{-- Gato a dormir com Z e estrelas (resources/js/cenas/sono.js) --}}
            @include('partials.animacao', [
                'nome' => 'sono',
                'classes' => 'absolute inset-y-0 right-0 hidden w-1/2 md:block [mask-image:linear-gradient(to_left,black_70%,transparent)]',
            ])
            <div class="relative">
                <p class="flex items-center gap-2 text-xs font-semibold tracking-wider text-primary uppercase"><i data-lucide="coffee" class="h-4 w-4"></i> Pausa</p>
                <h1 class="page-title mt-1">Zona de <span class="text-gradient">descanso</span></h1>
                <p class="page-subtitle">Um minuto para desligar: brinca com a água, bate recordes, desafia um amigo ou desenha um caleidoscópio.</p>
            </div>
        </header>

        <div data-separadores class="space-y-4">
            <div role="tablist" aria-label="Atividades" class="flex flex-wrap gap-2">
                @foreach ($atividades as $atividade)
                    @php $livre = $membro || $atividade['publica']; @endphp
                    <button type="button" role="tab" id="separador-{{ $atividade['id'] }}"
                        aria-controls="painel-{{ $atividade['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        tabindex="{{ $loop->first ? '0' : '-1' }}"
                        @class(['separador', 'is-bloqueado' => ! $livre])
                        @unless ($livre) title="Entra para desbloquear" @endunless>
                        <i data-lucide="{{ $livre ? $atividade['icone'] : 'lock' }}" class="h-4 w-4"></i>
                        {{ $atividade['nome'] }}
                        @unless ($livre)<span class="sr-only">(precisa de sessão iniciada)</span>@endunless
                    </button>
                @endforeach
            </div>

            @foreach ($atividades as $atividade)
                @php
                    $livre = $membro || $atividade['publica'];
                    $comRanking = $livre && $membro && ! empty($atividade['ranking']);
                @endphp
                <section role="tabpanel" id="painel-{{ $atividade['id'] }}" aria-labelledby="separador-{{ $atividade['id'] }}"
                    @unless ($loop->first) hidden @endunless class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="flex items-center gap-2 text-sm text-muted-foreground"><i data-lucide="mouse-pointer-click" class="h-4 w-4 shrink-0 text-primary"></i> {{ $atividade['dica'] }}</p>
                        @if ($livre)
                            @include('partials.botao-som')
                        @endif
                    </div>

                    <div @class(['grid gap-4', 'lg:grid-cols-[minmax(0,1fr)_17rem]' => $comRanking])>
                        <div class="palco-descanso relative h-[26rem] overflow-hidden rounded-3xl border border-border bg-background/70 md:h-[34rem]">
                            @if ($livre)
                                @include('partials.animacao', [
                                    'nome' => $atividade['id'],
                                    'interativa' => true,
                                    'classes' => 'absolute inset-0 touch-none outline-none',
                                    'props' => $atividade['props'] ?? [],
                                ])
                            @else
                                {{-- Bloqueada para visitantes --}}
                                <div class="absolute inset-0 grid place-items-center p-6 text-center">
                                    <div class="max-w-sm space-y-4">
                                        <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-primary/10 text-primary"><i data-lucide="lock" class="h-6 w-6"></i></span>
                                        <h2 class="font-display text-2xl font-bold">{{ $atividade['nome'] }} é para membros</h2>
                                        <p class="text-sm text-muted-foreground">Cria uma conta grátis para desbloquear todos os jogos, os níveis de dificuldade e o ranking.</p>
                                        <div class="flex justify-center gap-2">
                                            <a href="{{ route('register') }}" class="btn-primary">Criar conta</a>
                                            <a href="{{ route('login') }}" class="btn-secondary">Entrar</a>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if ($comRanking)
                            {{-- Ranking (resources/js/ranking.js): top 10, o teu melhor e a última partida --}}
                            <aside class="ranking glass-card rounded-3xl p-5" aria-labelledby="titulo-ranking-{{ $atividade['id'] }}"
                                data-ranking="{{ $atividade['id'] }}" data-url="{{ route('descanso.ranking', $atividade['id']) }}"
                                data-enviar="{{ route('descanso.pontuacao') }}" data-partida="{{ route('descanso.partida') }}">
                                <h2 id="titulo-ranking-{{ $atividade['id'] }}" class="flex items-center gap-2 font-display text-lg font-bold">
                                    <i data-lucide="trophy" class="h-5 w-5 text-gold"></i> Ranking
                                </h2>
                                <ol data-ranking-lista class="mt-3 space-y-1.5"></ol>
                                <p data-ranking-meu class="mt-4 border-t border-border pt-3 text-xs text-muted-foreground">A carregar...</p>
                                <p data-ranking-aviso class="mt-1 text-xs font-semibold text-primary" role="status"></p>
                            </aside>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        @guest
            <p class="text-center text-sm text-muted-foreground">
                Gostaste? Com conta tens mais 5 atividades, níveis de dificuldade e ranking entre jogadores.
                <a href="{{ route('register') }}" class="link">Criar conta</a>
            </p>
        @endguest
    </div>
@endsection
