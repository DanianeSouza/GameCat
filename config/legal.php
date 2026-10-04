<?php

/**
 * Dados usados nos Termos de Utilização e na Política de Privacidade.
 * Ao mudar o texto de alguma dessas páginas, atualiza "atualizado_em".
 */
return [

    /* Responsável pelo site (aparece nos Termos e no rodapé). */
    'responsavel' => env('LEGAL_RESPONSAVEL', 'Daniane Souza'),

    /* Email de contacto para dúvidas, pedidos sobre dados e denúncias. Vazio = não é mostrado. */
    'contacto_email' => env('LEGAL_CONTACTO_EMAIL'),

    /* Data da última alteração dos Termos e da Política de Privacidade. */
    'atualizado_em' => '2026-10-03',

    /* Idade mínima para criar conta (Lei n.º 58/2019, artigo 16.º). */
    'idade_minima' => 13,

    /* Aviso prévio, em dias, antes de alterações aos Termos entrarem em vigor. */
    'aviso_alteracoes_dias' => 15,
];
