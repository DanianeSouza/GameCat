{{--
    Rodapé: uma frase de fecho com o gato e uma só linha com o essencial
    (legal, créditos obrigatórios da RAWG, voltar ao topo). Sem colunas de
    links: a navegação já está no menu lateral.
--}}
<footer class="rodape mt-16 border-t border-border/60 px-4 pt-10 pb-8 md:px-8 lg:px-10">
    <div class="mx-auto flex max-w-7xl flex-col gap-8">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/marca/gamecat-emblema-80.webp') }}" alt="" width="48" height="48"
                loading="lazy" decoding="async" class="rodape__gato h-12 w-12 rounded-lg">
            <p class="font-display text-xl font-semibold text-balance text-foreground md:text-2xl">
                Joga, avalia e guarda o que vale a pena. O gato trata do resto.
            </p>
        </div>

        <div class="rodape__linha">
            <span>&copy; {{ date('Y') }} {{ config('legal.responsavel') }} · projeto académico</span>
            <a href="{{ route('termos') }}">Termos de Utilização</a>
            <a href="{{ route('privacidade') }}">Privacidade</a>
            {{-- Obrigatório no plano gratuito da RAWG: link para a fonte em todas as páginas com os dados --}}
            <a href="https://rawg.io" target="_blank" rel="noopener">Dados e imagens: RAWG</a>
            <a href="#conteudo" class="rodape__topo">Voltar ao topo <i data-lucide="arrow-up" class="inline h-3.5 w-3.5"></i></a>
        </div>
    </div>
</footer>
