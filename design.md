# Design — GameCat

Sistema de design do GameCat (começou como "Xbox CRM"). Todas as páginas
seguem estas regras. Para mudar algo no design, muda primeiro este ficheiro e
os tokens em `resources/css/app.css` (bloco `@theme`).

## Estilo
Noite azul profunda, néon azul e magenta, cartões de vidro (glassmorphism) e
detalhes em píxeis retro (o gato do logótipo, os jogos da zona de descanso).
Só existe tema escuro.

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
| `accent` / `magenta` | `#FF3EC9` | destaques, estúdios |
| `border` | `rgb(38 48 96 / .8)` | contornos |
| `cyan` | `#38C8FF` | área de jogos |
| `gold` | `#FFD54F` | estrelas, prémios, administração |
| `danger` | `#FF5252` | apagar, PEGI 18, favoritos |

Nas views usa-se sempre o nome do token (`bg-card`, `text-primary`), nunca
valores soltos. Elementos gráficos (estrelas vazias, ícones informativos)
têm pelo menos contraste 3:1; texto 4,5:1 (WCAG 2.1 AA, verificado pelo
axe nos testes E2E).

## Tipografia
- Títulos: **Space Grotesk** 500/700
- Texto: **Plus Jakarta Sans** (variável)
- As fontes são instaladas por npm (`@fontsource`), não pelo Google Fonts.

## Ícones
Lucide (`<i data-lucide="nome" class="h-5 w-5"></i>`). Os ícones disponíveis
estão registados em `resources/js/app.js` (na lista de imports **e** no
objeto `icones`); para usar um novo, acrescenta-o nos dois sítios.

## Componentes (classes em `resources/css/app.css`)
`glass-card`, `page-header`, `page-title`, `page-subtitle`, `btn-primary`,
`btn-secondary`, `btn-ghost`, `btn-danger`, `field-label`, `field-input`,
`field-error`, `upload-box`, `chip-muted`, `chip-pegi`, `separador`,
`ranking`, `seta-carrossel`, `fundo-capas`.

Partials em `resources/views/partials/`: `animacao`, `avatar`, `botao-som`,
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
- Cada página começa com um cabeçalho (`page-header`).
- Todos os botões e links têm estado de foco visível.
- Nada de JavaScript inline (`onclick`, `onsubmit`): a Content-Security-Policy
  bloqueia. Usa atributos `data-` (`data-confirmar-envio`, `data-acao`,
  `data-submeter-ao-mudar`) tratados nos módulos JS.
- Sem números inventados: estatísticas vêm sempre da base de dados.
- Testar sempre em 375 px (telemóvel) e 1440 px (desktop).
