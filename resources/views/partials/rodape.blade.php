{{-- Rodapé: marca, atalhos do catálogo, informação legal e créditos obrigatórios (RAWG). --}}
<footer class="rodape relative mt-8 border-t border-border/60 px-4 pt-12 pb-8 md:px-8 lg:px-10">
    <div class="mx-auto grid max-w-7xl gap-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div class="space-y-4">
            <a href="{{ route('home') }}" class="inline-block rounded-xl">
                <img src="{{ asset('images/marca/gamecat-logo-480.webp') }}" alt="{{ config('app.name') }}" width="160" height="151"
                    loading="lazy" decoding="async" class="h-auto w-40 rounded-2xl">
            </a>
            <p class="max-w-xs text-sm leading-relaxed text-muted-foreground">
                Catálogo de jogos de mobile, PC e consolas, com reviews da comunidade.
            </p>
        </div>

        <nav aria-label="Atalhos do catálogo">
            <h2 id="rodape-catalogo" class="rodape__titulo">Catálogo</h2>
            <ul class="rodape__lista">
                <li><a href="{{ route('jogos.index') }}">Jogos</a></li>
                <li><a href="{{ route('plataformas.index') }}">Plataformas</a></li>
                <li><a href="{{ route('estudios.index') }}">Estúdios</a></li>
                <li><a href="{{ route('editoras.index') }}">Editoras</a></li>
                @auth<li><a href="{{ route('estatisticas') }}">Estatísticas</a></li>@endauth
                <li><a href="{{ route('descanso') }}">Zona de descanso</a></li>
            </ul>
        </nav>

        <nav aria-labelledby="rodape-seccoes">
            <h2 id="rodape-seccoes" class="rodape__titulo">Plataformas</h2>
            <ul class="rodape__lista">
                @foreach (\App\Support\Plataformas::porSeccao() as $familias)
                    @foreach ($familias as $familia => $dados)
                        <li><a href="{{ route('plataformas.show', $familia) }}">{{ $dados['nome'] }}</a></li>
                    @endforeach
                @endforeach
            </ul>
        </nav>

        <nav aria-labelledby="rodape-legal">
            <h2 id="rodape-legal" class="rodape__titulo">Informação</h2>
            <ul class="rodape__lista">
                <li><a href="{{ route('termos') }}">Termos de Utilização</a></li>
                <li><a href="{{ route('privacidade') }}">Política de Privacidade</a></li>
                {{-- Obrigatório no plano gratuito da RAWG: link para a fonte em todas as páginas com os dados --}}
                <li><a href="https://rawg.io" target="_blank" rel="noopener">Dados e imagens: RAWG <i data-lucide="external-link" class="inline h-3 w-3"></i></a></li>
            </ul>
        </nav>
    </div>

    <div class="mx-auto mt-10 flex max-w-7xl flex-col gap-3 border-t border-border/60 pt-6 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
        <p>&copy; {{ date('Y') }} {{ config('legal.responsavel') }}. Projeto académico; todos os direitos reservados.</p>
        <a href="#conteudo" class="inline-flex items-center gap-1.5 font-semibold hover:text-foreground">
            Voltar ao topo <i data-lucide="arrow-up" class="h-3.5 w-3.5"></i>
        </a>
    </div>
</footer>
