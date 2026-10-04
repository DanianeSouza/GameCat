@extends('layouts.dashboard')

@section('title', $jogo->nome)

@section('content')
    @php
        $ehAdmin = auth()->user()?->can('gerir-catalogo') ?? false;
        $quando = fn ($data) => \Carbon\Carbon::parse($data)->locale(app()->getLocale())->diffForHumans();
    @endphp

    <div class="space-y-8">
        <a href="{{ route('jogos.index') }}" class="inline-flex items-center text-sm font-bold text-muted-foreground hover:text-primary">
            <i data-lucide="arrow-left" class="mr-2 h-4 w-4"></i> Voltar ao Catálogo
        </a>

        {{-- Ficha do jogo: a capa ocupa o fundo; o texto fica à esquerda,
             sobre um gradiente para continuar legível --}}
        {{-- data-visto: fica nos "vistos recentemente" da gaveta (navegacao.js) --}}
        <section @if ($jogo->cor) style="--cor: {{ $jogo->cor }}" @endif
            data-visto="{{ json_encode(['id' => $jogo->id, 'nome' => $jogo->nome, 'url' => route('jogos.show', $jogo->id, false), 'capa' => $jogo->capa ? parse_url(\App\Support\Imagens::urlMiniatura($jogo->capa), PHP_URL_PATH) : null]) }}"
            class="ficha esqueleto relative isolate overflow-hidden rounded-2xl border border-border bg-card-solid">
            @if ($jogo->capa)
                {{-- .vt-capa: a capa clicada na lista "voa" até aqui (ver movimento.js) --}}
                <img src="{{ asset('storage/' . $jogo->capa) }}" alt="" decoding="async"
                    class="vt-capa img-suave absolute inset-0 -z-10 h-full w-full object-cover">
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-background via-background/85 to-background/20"></div>
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-background via-transparent to-transparent"></div>
            @else
                <div class="absolute inset-0 -z-10 bg-card-solid"></div>
            @endif

            <div class="flex min-h-[24rem] flex-col justify-end gap-6 p-6 md:min-h-[28rem] md:p-10">
                <div class="max-w-2xl">
                    <a href="{{ route('jogos.porEstudio', $jogo->estudio_id) }}"
                        class="ficha__estudio text-sm font-semibold tracking-wide hover:underline">{{ $jogo->estudio_nome }}</a>
                    <h1 class="mt-2 font-display text-4xl leading-[1.05] font-bold tracking-tight text-balance text-white md:text-6xl">{{ $jogo->nome }}</h1>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        @if ($mediaRating)
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gold/30 bg-black/40 px-3 py-1.5 text-sm font-bold text-gold backdrop-blur-md">
                                <i data-lucide="star" class="h-4 w-4 fill-gold"></i> {{ number_format($mediaRating, 1) }}
                                <span class="font-medium text-white/60">({{ $totalReviews }})</span>
                            </span>
                        @endif
                        @if ($jogo->genero)
                            <span class="chip bg-black/40 px-3 py-1.5 backdrop-blur-md">{{ $jogo->genero }}</span>
                        @endif

                        @if ($jogo->pegi)
                            <span class="inline-flex items-center rounded-lg border border-danger/30 bg-black/40 px-3 py-1.5 text-xs font-bold text-danger backdrop-blur-md">PEGI {{ $jogo->pegi }}</span>
                        @endif
                        <span class="chip bg-black/40 px-3 py-1.5 backdrop-blur-md">
                            <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                            {{ \Carbon\Carbon::parse($jogo->data_lancamento)->locale(app()->getLocale())->translatedFormat('j M Y') }}
                        </span>
                    </div>
                </div>

                @php $lojasComLink = $lojas->whereNotNull('url'); @endphp
                <div class="flex flex-wrap gap-2" style="--i: 1">
                    @if ($lojasComLink->isNotEmpty())
                        <a href="#onde-jogar" class="btn-primary">
                            <i data-lucide="gamepad-2" class="h-4 w-4"></i> Jogar agora
                        </a>
                    @endif
                    @if ($videos->isNotEmpty())
                        <a href="#trailers" class="btn-secondary bg-black/40 backdrop-blur-md">
                            <i data-lucide="play" class="h-4 w-4"></i> Ver trailer
                        </a>
                    @endif
                @auth
                        {{-- data-favorito: o JS envia por fetch e anima o coração (ver interacoes.js) --}}
                        <form action="{{ route('favoritos.toggle', $jogo->id) }}" method="POST" data-favorito>
                            @csrf
                            <button type="submit" @class([
                                'favorito relative btn-secondary bg-black/40 backdrop-blur-md',
                                'is-favorito' => $ehFavorito,
                            ]) aria-pressed="{{ $ehFavorito ? 'true' : 'false' }}">
                                <span class="favorito__coracao relative inline-flex">
                                    <i data-lucide="heart" class="h-4 w-4"></i>
                                </span>
                                <span data-favorito-texto>{{ $ehFavorito ? 'Nos favoritos' : 'Adicionar aos favoritos' }}</span>
                            </button>
                            <span class="sr-only" aria-live="polite" data-favorito-aviso></span>
                        </form>
                        @can('gerir-catalogo')
                            <a href="{{ route('jogos.edit', $jogo->id) }}" class="btn-secondary bg-black/40 backdrop-blur-md">
                                <i data-lucide="square-pen" class="h-4 w-4"></i> Editar
                            </a>
                        @endcan
                @endauth
                </div>
            </div>
        </section>

        {{-- Sobre o jogo (à esquerda) e ficha técnica: onde jogar, editoras e lojas (à direita) --}}
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div>
            {{-- Sobre o jogo: recolhido se for longo ("Ler mais"). As descrições da RAWG
                 vêm em inglês: traducao.js traduz para o idioma do browser com o
                 tradutor do próprio Chrome (no dispositivo), com "Ver original". --}}
            @if (! empty($jogo->descricao))
                <section class="max-w-3xl space-y-3" aria-labelledby="titulo-sobre">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="titulo-sobre" class="section-title">Sobre o jogo</h2>
                        <div data-traducao-barra class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground" hidden></div>
                    </div>
                    <div data-descricao class="descricao is-recolhida">
                        <div data-traduzir lang="{{ $jogo->rawg_id ? 'en' : 'pt' }}" class="descricao__texto space-y-4 leading-relaxed text-pretty text-foreground/85">
                            @foreach (preg_split('/\R{2,}/', trim($jogo->descricao)) as $paragrafo)
                                <p class="whitespace-pre-line">{{ $paragrafo }}</p>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" data-descricao-alternar class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary/80" hidden aria-expanded="false">
                        <span data-rotulo>Ler mais</span>
                        <i data-lucide="chevron-down" class="h-4 w-4 transition-transform"></i>
                    </button>
                </section>
            @endif
            </div>

            <aside id="onde-jogar" style="--i: 1" aria-labelledby="titulo-ficha-tecnica"
                class="h-fit scroll-mt-24 rounded-2xl border border-border bg-card-solid p-5">
                <h2 id="titulo-ficha-tecnica" class="mb-4 font-display text-lg font-bold">Onde jogar</h2>
                <dl class="space-y-4 text-sm">
                    @if ($jogo->plataformas->isNotEmpty())
                        <div>
                            <dt class="mb-2 text-sm font-medium text-muted-foreground">Plataformas</dt>
                            <dd class="space-y-2">
                                @foreach ($jogo->plataformas->groupBy('familia') as $familia => $lista)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('plataformas.show', $familia) }}" class="etiqueta-familia hover:border-primary hover:text-primary">{{ \App\Support\Plataformas::nome($familia) }}</a>
                                        {{-- Só lista as plataformas concretas quando dizem mais do que a família (PS5, PS4...) --}}
                                        @php $nomes = $lista->pluck('nome')->reject(fn ($n) => $n === \App\Support\Plataformas::nome($familia)); @endphp
                                        @if ($nomes->isNotEmpty())
                                            <span class="text-muted-foreground">{{ $nomes->implode(', ') }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    @if ($lojas->isNotEmpty())
                        <div>
                            <dt class="mb-2 text-sm font-medium text-muted-foreground">Onde comprar</dt>
                            <dd class="space-y-2">
                                @foreach ($lojas as $loja)
                                    @if ($loja->url)
                                        {{-- Link externo para a página do jogo na loja (vem da RAWG) --}}
                                        <a href="{{ $loja->url }}" target="_blank" rel="noopener noreferrer nofollow" class="loja-link">
                                            <i data-lucide="shopping-bag" class="h-4 w-4 text-primary"></i>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate font-semibold text-foreground">{{ $loja->nome }}</span>
                                                @if ($loja->dominio)<span class="block truncate text-xs text-muted-foreground">{{ $loja->dominio }}</span>@endif
                                            </span>
                                            <i data-lucide="external-link" class="h-4 w-4 text-muted-foreground"></i>
                                            <span class="sr-only">(abre noutro separador)</span>
                                        </a>
                                    @else
                                        <a href="{{ route('jogos.index', ['loja' => $loja->slug]) }}" class="chip hover:text-primary">{{ $loja->nome }}</a>
                                    @endif
                                @endforeach
                            </dd>
                        </div>
                    @endif
                    <div>
                        <dt class="mb-1 text-sm font-medium text-muted-foreground">Estúdio</dt>
                        <dd><a href="{{ route('jogos.porEstudio', $jogo->estudio_id) }}" class="link">{{ $jogo->estudio_nome }}</a></dd>
                    </div>
                    @if ($editoras->isNotEmpty())
                        <div>
                            <dt class="mb-1 text-sm font-medium text-muted-foreground">{{ $editoras->count() === 1 ? 'Editora' : 'Editoras' }}</dt>
                            <dd class="flex flex-wrap gap-x-3 gap-y-1">
                                @foreach ($editoras as $editora)
                                    <a href="{{ route('editoras.show', $editora->id) }}" class="link">{{ $editora->nome }}</a>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>
            </aside>
        </div>

        {{-- Trailers (vídeos da RAWG): um leitor e, se houver mais, a lista para trocar --}}
        @if ($videos->isNotEmpty())
            @php $primeiro = $videos->first(); @endphp
            <section id="trailers" class="scroll-mt-24 space-y-4" aria-labelledby="titulo-trailers" data-trailers>
                <h2 id="titulo-trailers" class="section-title"><i data-lucide="clapperboard" class="h-5 w-5 text-primary"></i> Trailers</h2>
                <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_16rem]">
                    <div class="overflow-hidden rounded-2xl border border-border bg-black">
                        <video data-trailer-leitor controls playsinline preload="none" class="aspect-video w-full"
                            poster="{{ $primeiro->imagem }}" aria-label="Trailer: {{ $primeiro->nome }}">
                            <source src="{{ $primeiro->url_max ?? $primeiro->url_480 }}" type="video/mp4">
                            O teu browser não reproduz vídeo. <a href="{{ $primeiro->url_max ?? $primeiro->url_480 }}">Descarregar o trailer</a>.
                        </video>
                    </div>
                    @if ($videos->count() > 1)
                        <ul class="flex gap-3 lg:flex-col" aria-label="Escolher trailer">
                            @foreach ($videos as $video)
                                <li class="min-w-0 flex-1 lg:flex-none">
                                    <button type="button" data-trailer="{{ $video->url_max ?? $video->url_480 }}" data-poster="{{ $video->imagem }}"
                                        data-nome="{{ $video->nome }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="trailer-opcao">
                                        <span class="relative block aspect-video w-full overflow-hidden rounded-lg bg-secondary">
                                            @if ($video->imagem)<img src="{{ $video->imagem }}" alt="" loading="lazy" class="h-full w-full object-cover">@endif
                                            <span class="absolute inset-0 grid place-items-center bg-black/30"><i data-lucide="play" class="h-6 w-6 text-white"></i></span>
                                        </span>
                                        <span class="mt-1.5 block truncate text-left text-xs font-semibold">{{ $video->nome }}</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endif

        {{-- Galeria: imagem grande com setas, miniaturas por baixo e zoom em ecrã
             inteiro (resources/js/galeria.js). Admin pode juntar e remover imagens. --}}
        @php
            $imagensVer = $imagensGaleria->map(fn ($imagem) => (object) [
                'id' => $imagem->id,
                'grande' => asset('storage/' . $imagem->caminho),
                'mini' => \App\Support\Imagens::urlMiniatura($imagem->caminho),
            ])->values();
        @endphp
        @if ($imagensVer->isNotEmpty() || $ehAdmin)
            <section class="space-y-4" aria-labelledby="titulo-galeria">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="titulo-galeria" class="section-title">Galeria</h2>
                    @if ($ehAdmin)
                        <form action="{{ route('imagens.store', $jogo->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <label class="btn-secondary cursor-pointer">
                                <input type="file" name="imagens[]" accept="image/*" multiple required data-submeter-ao-mudar
                                    class="sr-only" aria-label="Adicionar imagens à galeria">
                                <i data-lucide="image-plus" class="h-4 w-4"></i> Adicionar imagens
                            </label>
                        </form>
                    @endif
                </div>
                @error('imagens')
                    <p class="field-error"><i data-lucide="circle-alert" class="h-4 w-4"></i>{{ $message }}</p>
                @enderror
                @error('imagens.*')
                    <p class="field-error"><i data-lucide="circle-alert" class="h-4 w-4"></i>{{ $message }}</p>
                @enderror

                @if ($imagensVer->isNotEmpty())
                    <div data-galeria aria-roledescription="galeria" aria-label="Imagens de {{ $jogo->nome }}" class="space-y-3">
                        <div class="galeria__palco group relative aspect-video overflow-hidden rounded-2xl border border-border bg-black">
                            @foreach ($imagensVer as $imagem)
                                <button type="button" data-galeria-slide="{{ $loop->index }}" data-grande="{{ $imagem->grande }}"
                                    @class(['galeria__slide absolute inset-0 cursor-zoom-in', 'is-ativa' => $loop->first])
                                    @unless ($loop->first) hidden @endunless
                                    aria-label="Ampliar imagem {{ $loop->iteration }} de {{ $imagensVer->count() }}">
                                    <img src="{{ $loop->first ? $imagem->grande : '' }}" data-src="{{ $imagem->grande }}" alt="Imagem {{ $loop->iteration }} de {{ $jogo->nome }}"
                                        decoding="async" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                            @if ($imagensVer->count() > 1)
                                <button type="button" data-galeria-anterior class="seta-carrossel absolute top-1/2 left-3 -translate-y-1/2" aria-label="Imagem anterior">
                                    <i data-lucide="chevron-left" class="h-5 w-5"></i>
                                </button>
                                <button type="button" data-galeria-seguinte class="seta-carrossel absolute top-1/2 right-3 -translate-y-1/2" aria-label="Imagem seguinte">
                                    <i data-lucide="chevron-right" class="h-5 w-5"></i>
                                </button>
                            @endif
                            <span class="pointer-events-none absolute bottom-3 left-3 rounded-lg bg-black/60 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur-md">
                                <span data-galeria-numero>1</span> / {{ $imagensVer->count() }}
                            </span>
                            <span class="pointer-events-none absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-lg bg-black/60 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur-md">
                                <i data-lucide="maximize-2" class="h-3.5 w-3.5"></i> Clica para ampliar
                            </span>
                        </div>

                        @if ($imagensVer->count() > 1)
                            <div data-carrossel class="relative">
                                <ul data-carrossel-pista class="carrossel-pista flex gap-2" aria-label="Miniaturas">
                                    @foreach ($imagensVer as $imagem)
                                        <li class="relative shrink-0">
                                            <button type="button" data-galeria-miniatura="{{ $loop->index }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                                class="galeria__miniatura" aria-label="Ver imagem {{ $loop->iteration }}">
                                                <img src="{{ $imagem->mini }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover">
                                            </button>
                                            @if ($ehAdmin)
                                                <form action="{{ route('imagens.destroy', $imagem->id) }}" method="POST" class="absolute top-1 right-1"
                                                    data-confirmar-envio="Remover esta imagem da galeria?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-md bg-black/70 p-1 text-white/80 hover:bg-danger hover:text-white"
                                                        title="Remover imagem" aria-label="Remover imagem {{ $loop->iteration }}">
                                                        <i data-lucide="x" class="h-3 w-3"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @include('partials.setas-carrossel', ['rotulo' => 'miniaturas'])
                            </div>
                        @endif
                    </div>

                    {{-- Ecrã inteiro (zoom): setas, teclado ← → e Esc, clique para aproximar --}}
                    <dialog data-lightbox class="lightbox" aria-label="Imagem ampliada">
                        <img data-lightbox-imagem alt="" class="lightbox__imagem">
                        <button type="button" data-lightbox-fechar class="lightbox__botao top-4 right-4" aria-label="Fechar"><i data-lucide="x" class="h-5 w-5"></i></button>
                        @if ($imagensVer->count() > 1)
                            <button type="button" data-lightbox-anterior class="lightbox__botao top-1/2 left-4 -translate-y-1/2" aria-label="Imagem anterior"><i data-lucide="chevron-left" class="h-6 w-6"></i></button>
                            <button type="button" data-lightbox-seguinte class="lightbox__botao top-1/2 right-4 -translate-y-1/2" aria-label="Imagem seguinte"><i data-lucide="chevron-right" class="h-6 w-6"></i></button>
                        @endif
                        <p class="lightbox__legenda"><span data-lightbox-numero>1</span> / {{ $imagensVer->count() }} · clica na imagem para aproximar</p>
                    </dialog>
                @else
                    <p class="empty-state"><i data-lucide="image" class="h-6 w-6"></i> Ainda não há imagens na galeria deste jogo.</p>
                @endif
            </section>
        @endif

        {{-- Reviews --}}
        <section class="space-y-6" aria-labelledby="titulo-reviews">
            <h2 id="titulo-reviews" class="section-title">
                <i data-lucide="message-square" class="h-5 w-5 text-primary"></i>
                Avaliações da Comunidade
                <span class="chip-muted ml-1">{{ $totalReviews }}</span>
            </h2>

            @auth
                <form method="POST" action="{{ route('reviews.store', $jogo->id) }}"
                    class="cartao relative overflow-hidden rounded-2xl p-6">
                    @csrf
                    <h3 class="mb-4 font-bold">{{ $minhaReview ? 'A tua avaliação' : 'Deixar uma avaliação' }}</h3>

                    <fieldset class="mb-4">
                        <legend class="sr-only">Classificação de 1 a 5 estrelas</legend>
                        <div class="rating-input">
                            @for ($i = 5; $i >= 1; $i--)
                                <input type="radio" id="rating-{{ $i }}" name="rating" value="{{ $i }}"
                                    @checked((int) old('rating', $minhaReview->rating ?? 0) === $i) @if ($i === 1) required @endif>
                                <label for="rating-{{ $i }}" title="{{ $i }} {{ $i == 1 ? 'estrela' : 'estrelas' }}">
                                    <i data-lucide="star"></i>
                                    <span class="sr-only">{{ $i }} {{ $i == 1 ? 'estrela' : 'estrelas' }}</span>
                                </label>
                            @endfor
                        </div>
                        @include('partials.erro', ['campo' => 'rating'])
                    </fieldset>

                    <label for="comentario" class="sr-only">Comentário (opcional)</label>
                    <textarea id="comentario" name="comentario" rows="3" class="field-input min-h-[100px] p-4"
                        placeholder="O que achaste do jogo? Partilha a tua experiência (opcional)…">{{ old('comentario', $minhaReview->comentario ?? '') }}</textarea>
                    @include('partials.erro', ['campo' => 'comentario'])

                    <div class="mt-4 flex justify-end">
                        <button type="submit" class="btn-primary">{{ $minhaReview ? 'Atualizar Avaliação' : 'Publicar Avaliação' }}</button>
                    </div>
                </form>
            @else
                <div class="cartao flex flex-col items-start gap-3 rounded-2xl p-6 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-muted-foreground">Inicia sessão para deixares a tua avaliação.</p>
                    <a href="{{ route('login') }}" class="btn-primary">
                        <i data-lucide="log-in" class="h-4 w-4"></i> Entrar
                    </a>
                </div>
            @endauth

            <div class="space-y-4">
                @forelse ($reviews as $review)
                    @php $respostasDaReview = $respostas->get($review->id, collect()); @endphp
                    <article id="review-{{ $review->id }}" class="cartao group flex scroll-mt-24 flex-col gap-4 rounded-2xl p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <a @if (auth()->check() && ! $review->autor_removido) href="{{ route('users.perfil', $review->user_id) }}" @endif tabindex="-1" aria-hidden="true">
                                    @include('partials.avatar', [
                                        'nome' => $review->username,
                                        'id' => $review->user_id,
                                        'foto' => $review->user_avatar,
                                    ])
                                </a>
                                <div class="min-w-0">
                                    @if (auth()->check() && ! $review->autor_removido)<a href="{{ route('users.perfil', $review->user_id) }}" class="block truncate font-bold text-foreground hover:text-primary">{{ $review->username }}</a>@else<span @class(['block truncate font-bold', 'text-foreground' => ! $review->autor_removido, 'italic text-muted-foreground' => $review->autor_removido])>{{ $review->username }}</span>@endif
                                    <time class="text-xs text-muted-foreground" datetime="{{ $review->created_at }}">{{ $quando($review->created_at) }}</time>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <span class="chip-rating px-2 py-1">
                                    <i data-lucide="star" class="h-3 w-3 fill-gold"></i> {{ number_format($review->rating, 1) }}
                                </span>
                                @can('denunciar-review', $review)
                                    <form action="{{ route('denuncias.store', $review->id) }}" method="POST"
                                        data-confirmar-envio="Denunciar esta review como inadequada?">
                                        @csrf
                                        <button type="submit"
                                            class="rounded-lg p-1 text-muted-foreground transition-opacity hover:text-danger md:opacity-0 md:group-hover:opacity-100 md:focus-visible:opacity-100"
                                            title="Denunciar" aria-label="Denunciar review de {{ $review->username }}">
                                            <i data-lucide="flag" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>

                        @if ($review->comentario)
                            <p class="text-sm leading-relaxed whitespace-pre-line text-foreground/90">{{ $review->comentario }}</p>
                        @endif

                        <div class="flex flex-wrap items-center gap-4 text-xs font-bold text-muted-foreground">
                            @auth
                                <button type="button" data-toggle="#responder-{{ $review->id }}" aria-controls="responder-{{ $review->id }}"
                                    class="flex items-center gap-1.5 hover:text-primary">
                                    <i data-lucide="reply" class="h-3 w-3"></i> Responder
                                </button>
                            @endauth
                            <button type="button" data-share-url="{{ route('jogos.show', $jogo->id) }}#review-{{ $review->id }}"
                                data-share-title="Review de {{ $review->username }} a {{ $jogo->nome }}"
                                class="flex items-center gap-1.5 hover:text-foreground">
                                <i data-lucide="share-2" class="h-3 w-3"></i> <span data-share-label>Partilhar</span>
                            </button>
                            {{-- O autor apaga a sua review; admin e moderador apagam qualquer uma --}}
                            @can('apagar-review', $review)
                                @php $eMinha = $review->user_id == Auth::id(); @endphp
                                <form action="{{ route('reviews.destroy', $review->id) }}" method="POST"
                                    data-confirmar-envio="{{ $eMinha ? 'Apagar a tua review?' : 'Apagar esta review (moderação)?' }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="flex items-center gap-1.5 hover:text-danger">
                                        <i data-lucide="trash" class="h-3 w-3"></i> {{ $eMinha ? 'Apagar a minha review' : 'Apagar review' }}
                                    </button>
                                </form>
                            @endcan
                        </div>

                        @if ($respostasDaReview->isNotEmpty())
                            <div class="space-y-4 border-l-2 border-border pl-4">
                                @foreach ($respostasDaReview as $resposta)
                                    <div class="flex gap-3">
                                        <a @if (auth()->check() && ! $resposta->autor_removido) href="{{ route('users.perfil', $resposta->user_id) }}" @endif tabindex="-1" aria-hidden="true">
                                            @include('partials.avatar', [
                                                'nome' => $resposta->username,
                                                'id' => $resposta->user_id,
                                                'foto' => $resposta->user_avatar,
                                                'classes' => 'h-8 w-8 text-xs',
                                            ])
                                        </a>
                                        <div class="min-w-0 flex-1 rounded-xl border border-border bg-secondary/30 p-4">
                                            <div class="mb-1 flex items-center justify-between gap-2">
                                                @if (auth()->check() && ! $resposta->autor_removido)<a href="{{ route('users.perfil', $resposta->user_id) }}" class="truncate text-sm font-bold text-foreground hover:text-primary">{{ $resposta->username }}</a>@else<span @class(['truncate text-sm font-bold', 'text-foreground' => ! $resposta->autor_removido, 'italic text-muted-foreground' => $resposta->autor_removido])>{{ $resposta->username }}</span>@endif
                                                <div class="flex shrink-0 items-center gap-2">
                                                    <time class="text-[10px] text-muted-foreground" datetime="{{ $resposta->created_at }}">{{ $quando($resposta->created_at) }}</time>
                                                    @can('apagar-resposta', $resposta)
                                                        <form action="{{ route('respostas.destroy', $resposta->id) }}" method="POST"
                                                            data-confirmar-envio="Apagar esta resposta?">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="rounded p-0.5 text-muted-foreground hover:text-danger"
                                                                title="Apagar resposta" aria-label="Apagar resposta">
                                                                <i data-lucide="trash" class="h-3 w-3"></i>
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </div>
                                            <p class="text-xs leading-relaxed text-foreground/80">{{ $resposta->comentario }}</p>
                                        </div>
                                    </div>
                                @endforeach

                            </div>
                        @endif
                        @auth
                            <form id="responder-{{ $review->id }}" action="{{ route('respostas.store', $review->id) }}" method="POST"
                                class="flex flex-col gap-2 border-l-2 border-primary/30 pl-4 sm:flex-row" hidden>
                                @csrf
                                <label for="resposta-{{ $review->id }}" class="sr-only">Responder a esta review</label>
                                <input id="resposta-{{ $review->id }}" type="text" name="comentario" class="field-input py-2.5"
                                    placeholder="Responder a {{ $review->username }}…" required maxlength="500">
                                <button type="submit" class="btn-secondary shrink-0">
                                    <i data-lucide="reply" class="h-4 w-4"></i> Responder
                                </button>
                            </form>
                        @endauth
                    </article>
                @empty
                    <p class="empty-state">
                        <i data-lucide="message-square" class="h-6 w-6"></i>
                        Sê o primeiro a avaliar este jogo.
                    </p>
                @endforelse
            </div>
        </section>

        {{-- Jogos semelhantes: mesmo estúdio primeiro, depois o mesmo género --}}
        @if ($semelhantes->isNotEmpty())
            <section class="space-y-4" aria-labelledby="titulo-semelhantes">
                <h2 id="titulo-semelhantes" class="section-title">Também podes gostar</h2>
                <div data-carrossel class="relative">
                    <div data-carrossel-pista class="carrossel-pista -mx-1 -mt-3 flex gap-4 px-1 pt-4 pb-2">
                        @foreach ($semelhantes as $semelhante)
                            @include('partials.cartao-capa', ['jogo' => $semelhante, 'i' => $loop->index, 'classes' => 'w-64 shrink-0 snap-start'])
                        @endforeach
                    </div>
                    @include('partials.setas-carrossel', ['rotulo' => 'jogos semelhantes'])
                </div>
            </section>
        @endif
    </div>
@endsection
