# Design — GameCat

Sistema de design do GameCat (começou como "Xbox CRM"). Todas as páginas
seguem estas regras. Para mudar algo no design, muda primeiro este ficheiro e
os tokens em `resources/css/app.css` (bloco `@theme`).

## Estilo — "arcade noturno"
Noite azul profunda, superfícies sólidas com contorno fino e uma só cor de
destaque (azul). A personalidade vem dos píxeis: o gato do logótipo, a letra
de píxeis nos números e nos jogos, o marcador azul quadrado no menu. Só
existe tema escuro.

Revisto com a auditoria anti-IA (Hallmark) e depois comparado lado a lado
com o visual anterior. Ficou: superfícies sólidas, fundo só com píxeis,
cabeçalhos lisos com traço azul, placar em letra de píxeis, rótulos em
minúsculas, sem animações a cada scroll. Voltou ao anterior, por escolha:
a palavra destacada dos títulos e o nome GameCat em gradiente azul ->
magenta, o rodapé com colunas, e o ecrã de entrar/registar (brilhos,
painel em gradiente e cartão de vidro), sempre com as letras e os botões novos.
No ranking, o pódio é um diamante em píxeis (ouro, prata, bronze).

## Cores (tokens em `resources/css/app.css`)
| Token | Valor | Uso |
| --- | --- | --- |
| `background` | `#070B1D` | fundo da página |
| `foreground` | `#F5F7FF` | texto principal |
| `card` / `card-solid` | `rgb(16 21 46 / .7)` / `#10152E` | cartões de vidro / cabeçalhos |
| `primary` | `#4D8DFF` | ações principais, item ativo do menu, anel de foco |
| `primary-foreground` | `#050A1F` | texto sobre `primary` (contraste AA) |
| `secondary` | `#1B2246` | botões secundários, chips |
| `muted-foreground` | `#9AA3C7` | texto secundário, placeholders |
| `magenta` | `#FF3EC9` | só nas animações e nos jogos (canvas) |
| `border` | `rgb(38 48 96 / .8)` | contornos |
| `cyan` | `#38C8FF` | área de jogos |
| `gold` | `#FFD54F` | estrelas, prémios, administração, 1.º lugar |
| `prata` / `bronze` | `#C9D1E8` / `#E09A5F` | 2.º e 3.º lugar do ranking |
| `danger` | `#FF5252` | apagar, PEGI 18, favoritos |

Nas views usa-se sempre o nome do token (`bg-card`, `text-primary`), nunca
valores soltos. Elementos gráficos (estrelas vazias, ícones informativos)
têm pelo menos contraste 3:1; texto 4,5:1 (WCAG 2.1 AA, verificado pelo
axe nos testes E2E).

## Tipografia
- Títulos: **Bricolage Grotesque** (variável), sempre direitos
- Texto: **Plus Jakarta Sans** (variável)
- Números e jogos: **Pixelify Sans** (`font-pixel`): placar, ranking, textos dos canvas
- As fontes são instaladas por npm (`@fontsource`), não pelo Google Fonts.

## Ícones
Lucide (`<i data-lucide="nome" class="h-5 w-5"></i>`). Os ícones disponíveis
estão registados em `resources/js/app.js` (na lista de imports **e** no
objeto `icones`); para usar um novo, acrescenta-o nos dois sítios.

## Componentes (classes em `resources/css/app.css`)
`cartao` (superfície sólida), `cartao-hover`, `texto-destaque` (palavra do
título e nome da marca em gradiente azul -> magenta), `placar` (números principais),
`page-header`, `page-title`, `page-subtitle`, `btn-primary`,
`btn-secondary`, `btn-ghost`, `btn-danger`, `field-label`, `field-input`,
`field-error`, `upload-box`, `chip-muted`, `chip-pegi`, `separador`,
`ranking`, `seta-carrossel`, `fundo-capas`.

Partials em `resources/views/partials/`: `animacao`, `avatar`, `botao-som`, `placar`, `rodape`,
`cartao-capa`, `estrelas`, `erro`, `fila-jogos`, `flash`, `nav`, `setas-carrossel`.

## Animações
- `partials/animacao` + `resources/js/animacoes.js`: montadas só quando
  ficam perto do ecrã e desmontadas ao sair.
- Cenas em canvas 2D em `resources/js/cenas` (arcade, órbitas, hiperespaço,
  gráfico, constelação, sono e os jogos da zona de descanso); cenas WebGL da
  Originkit em `resources/js/originkit`.
- Só `transform`/`opacity`; com "reduzir movimento" as decorativas não
  montam e as interativas (jogos) só mexem quando a pessoa joga.

## Regras
- Cada página começa com um cabeçalho (`page-header`), com o traço azul no topo.
- Azul nas ações; o gradiente azul -> magenta só em `texto-destaque`, no
  rodapé e no ecrã de entrar. Nada de `backdrop-blur` em superfícies sem nada por trás (exceto o cartão do login), `shadow` colorida, círculos
  `blur-[…]` decorativos ou `transition-all`.
- Rótulos em minúsculas ("Plataformas", não "PLATAFORMAS"); nada de eyebrows
  por cima dos títulos.
- Raios: contentores 1rem (`rounded-2xl`), cartões internos 0.75rem, botões e
  campos 0.5rem (`rounded-lg`).
- Hover: um só sinal (cor do contorno ou da superfície), sem levantar nem inclinar.
- Reticências com "…" e não "...".
- Todos os botões e links têm estado de foco visível.
- Nada de JavaScript inline (`onclick`, `onsubmit`): a Content-Security-Policy
  bloqueia. Usa atributos `data-` (`data-confirmar-envio`, `data-acao`,
  `data-submeter-ao-mudar`) tratados nos módulos JS.
- Sem números inventados: estatísticas vêm sempre da base de dados.
- Testar sempre em 375 px (telemóvel) e 1440 px (desktop).

## Navegação

Escolhida na comparação (gaveta, em vez da barra lateral ou da barra de ícones):

- **Cabeçalho** (`partials/cabecalho`) só no topo: menu, logótipo, links
  principais ao centro (o ativo leva o píxel azul por baixo), pesquisa e conta.
- **Pílula** (`partials/pilula`): aparece quando o cabeçalho sai do ecrã, no
  canto superior esquerdo (computador) ou em baixo ao centro (telemóvel):
  Menu, pesquisa e voltar ao topo.
- **Gaveta** (`partials/gaveta`, um `<dialog>`): pesquisa em jogos, estúdios
  ou editoras, pesquisas recentes, "Nesta página" (títulos `h2[id]`,
  separadores e atalhos da página com `@section('nesta-pagina')`), menu
  completo, vistos recentemente e conta. No computador pode ficar fixa ao lado.

Os links vêm todos de `App\Support\Navegacao`.

## Listas contínuas

Catálogo, estúdios, editoras e jogos por editora/plataforma usam
`->links('pagination::continuo')` + `data-lista-continua` na grelha: "Mostrar
mais" acrescenta a página seguinte, só quando se carrega no botão (nunca
sozinho). Sem JavaScript ficam os números.
