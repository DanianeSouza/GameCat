<?php

/*
 * Opções de interface do GameCat.
 *
 * navegacao: forma do menu principal.
 *   - lateral: barra lateral fixa à esquerda (a original);
 *   - gaveta:  cabeçalho completo em cima + botão de menu que acompanha o
 *              scroll e abre uma gaveta (navegação, pesquisa, "nesta página");
 *   - rail:    barra estreita de ícones à esquerda que mostra os nomes ao
 *              passar o rato, com a mesma gaveta.
 * Para experimentar sem mudar o .env: acrescentar ?navegacao=gaveta (ou
 * rail, ou lateral) a qualquer endereço; a escolha fica na sessão.
 */
return [
    'navegacao' => env('GAMECAT_NAVEGACAO', 'lateral'),
];
