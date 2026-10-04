{{--
    Pílula que acompanha o scroll (navegações "gaveta" e "rail"): aparece
    quando o cabeçalho sai do ecrã. No computador fica no canto superior
    esquerdo; no telemóvel, em baixo ao centro (ao alcance do polegar).
    Fica "inert" enquanto está escondida (ver navegacao.js).
--}}
@php $variante = $variante ?? 'gaveta'; @endphp
<div data-pilula inert @class(['pilula', 'lg:hidden' => $variante === 'rail'])>
    <button type="button" data-gaveta-abrir aria-controls="gaveta" aria-expanded="false" aria-haspopup="dialog" class="pilula__botao pilula__botao--menu">
        <i data-lucide="menu" class="h-5 w-5"></i>
        <span>Menu</span>
    </button>
    <span class="pilula__divisor" aria-hidden="true"></span>
    <button type="button" data-pesquisa-abrir aria-haspopup="dialog" aria-controls="pesquisa-rapida" class="pilula__botao" aria-label="Pesquisar">
        <i data-lucide="search" class="h-5 w-5"></i>
    </button>
    <button type="button" data-voltar-topo class="pilula__botao" aria-label="Voltar ao topo">
        <i data-lucide="arrow-up" class="h-5 w-5"></i>
    </button>
</div>
