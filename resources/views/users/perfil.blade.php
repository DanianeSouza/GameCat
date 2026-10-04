@extends('layouts.dashboard')

@section('title', $utilizador->name)

@section('content')
    @php
        $ehProprio = Auth::id() == $utilizador->id;
        $quando = fn ($data) => \Carbon\Carbon::parse($data)->locale(app()->getLocale())->diffForHumans();
        $estatisticas = [
            ['rotulo' => 'Reviews', 'valor' => $totalReviews, 'icone' => 'message-square'],
            ['rotulo' => 'Média das notas', 'valor' => $mediaDada ? number_format($mediaDada, 1) : '-', 'icone' => 'star'],
            ['rotulo' => 'Respostas', 'valor' => $totalRespostas, 'icone' => 'reply'],
            ['rotulo' => 'Jogos favoritos', 'valor' => $totalFavoritos, 'icone' => 'heart'],
            ['rotulo' => 'Estúdios seguidos', 'valor' => $totalSeguidos, 'icone' => 'building'],
        ];
    @endphp

    <div class="mx-auto max-w-5xl animate-fade-in space-y-8">
        {{-- Cabeçalho do perfil --}}
        <section class="glass-card relative overflow-hidden rounded-2xl">
            <div class="h-32 bg-gradient-to-r from-primary/20 via-cyan/20 to-violet/20"></div>
            <div class="relative flex flex-col gap-6 px-6 pb-6 md:flex-row md:items-end md:px-8">
                <div class="relative z-10 -mt-12 w-fit shrink-0 self-start rounded-full border-4 border-card-solid md:-mt-16 md:self-auto">
                    @include('partials.avatar', [
                        'nome' => $utilizador->name,
                        'id' => $utilizador->id,
                        'foto' => $utilizador->avatar,
                        'classes' => 'h-24 w-24 text-3xl md:h-32 md:w-32 md:text-4xl',
                    ])
                </div>
                <div class="min-w-0 flex-1">
                    {{-- O papel (admin/moderador) não é mostrado de propósito: não
                         indicar publicamente que contas valem a pena atacar (auditoria B1) --}}
                    <h1 class="text-2xl font-bold md:text-3xl">{{ $utilizador->name }}</h1>
                    <p class="mt-1 text-sm font-bold text-primary">
                        Membro desde {{ \Carbon\Carbon::parse($utilizador->created_at)->format('d/m/Y') }}
                    </p>
                    <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                        <span><strong class="text-foreground tabular-nums">{{ $totalSeguidores }}</strong> {{ $totalSeguidores == 1 ? 'seguidor' : 'seguidores' }}</span>
                        <span><strong class="text-foreground tabular-nums">{{ $totalASeguir }}</strong> a seguir</span>
                    </p>
                </div>
                <div class="flex gap-2">
                    @auth
                        @if ($ehProprio)
                            <a href="{{ route('profile.edit') }}" class="btn-secondary">
                                <i data-lucide="settings" class="h-4 w-4"></i> Editar perfil
                            </a>
                        @else
                            <form action="{{ route('users.seguir', $utilizador->id) }}" method="POST">
                                @csrf
                                @if ($aSeguir)
                                    <button type="submit"
                                        class="btn group/btn border border-primary/20 bg-primary/10 text-primary hover:border-danger/30 hover:bg-danger/10 hover:text-danger">
                                        <i data-lucide="user-check" class="h-4 w-4"></i>
                                        <span class="group-hover/btn:hidden">A Seguir</span>
                                        <span class="hidden group-hover/btn:inline">Deixar de Seguir</span>
                                    </button>
                                @else
                                    <button type="submit" class="btn-primary">
                                        <i data-lucide="user-plus" class="h-4 w-4"></i> Seguir
                                    </button>
                                @endif
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn-primary">
                            <i data-lucide="user-plus" class="h-4 w-4"></i> Seguir
                        </a>
                    @endauth
                </div>
            </div>
        </section>

        <div class="grid gap-6 md:grid-cols-3">
            {{-- Estatísticas e conquistas --}}
            <div class="space-y-6 md:col-span-1">
                <section class="glass-card rounded-2xl p-6">
                    <h2 class="mb-4 border-b border-border pb-2 font-bold">Estatísticas</h2>
                    <dl class="space-y-4">
                        @foreach ($estatisticas as $estatistica)
                            <div class="flex items-center justify-between gap-3">
                                <dt class="flex items-center gap-2 text-sm text-muted-foreground">
                                    <i data-lucide="{{ $estatistica['icone'] }}" class="h-4 w-4"></i> {{ $estatistica['rotulo'] }}
                                </dt>
                                <dd class="font-display font-bold tabular-nums">{{ $estatistica['valor'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section class="glass-card rounded-2xl p-6">
                    <h2 class="mb-4 flex items-center gap-2 border-b border-border pb-2 font-bold">
                        <i data-lucide="award" class="h-4 w-4 text-gold"></i> Conquistas
                    </h2>
                    @if ($badges->isNotEmpty())
                        <ul class="grid grid-cols-2 gap-3">
                            @foreach ($badges as $badge)
                                <li class="group relative flex flex-col items-center justify-center overflow-hidden rounded-xl border border-border bg-background p-3 text-center"
                                    title="{{ $badge['descricao'] }}">
                                    <div class="absolute inset-0 bg-gold/5 opacity-0 transition-opacity group-hover:opacity-100"></div>
                                    <i data-lucide="{{ $badge['lucide'] ?? 'award' }}" class="mb-2 h-6 w-6 {{ $badge['cor'] ?? 'text-primary' }}"></i>
                                    <span class="text-[11px] font-bold text-muted-foreground">{{ $badge['nome'] }}</span>
                                    <span class="sr-only">{{ $badge['descricao'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-muted-foreground">Ainda sem conquistas. Escrever reviews é o primeiro passo.</p>
                    @endif
                </section>
            </div>

            {{-- Reviews públicas --}}
            <section class="space-y-4 md:col-span-2" aria-labelledby="titulo-reviews">
                <h2 id="titulo-reviews" class="section-title">Reviews de {{ $utilizador->name }}</h2>

                @forelse ($reviews as $review)
                    <article class="glass-card flex flex-col gap-4 rounded-2xl p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('jogos.show', $review->jogo_id) }}#review-{{ $review->id }}"
                                    class="font-display text-lg font-bold hover:text-cyan">{{ $review->jogo_nome }}</a>
                                <time class="mt-0.5 block text-xs text-muted-foreground" datetime="{{ $review->created_at }}">{{ $quando($review->created_at) }}</time>
                            </div>
                            <span class="chip-rating shrink-0 px-2 py-1">
                                <i data-lucide="star" class="h-4 w-4 fill-gold"></i> {{ number_format($review->rating, 1) }}
                            </span>
                        </div>
                        @if ($review->comentario)
                            <p class="text-sm leading-relaxed whitespace-pre-line text-foreground/90">{{ $review->comentario }}</p>
                        @endif
                    </article>
                @empty
                    <p class="empty-state">
                        <i data-lucide="message-square" class="h-6 w-6"></i>
                        Ainda não escreveu nenhuma review.
                    </p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
