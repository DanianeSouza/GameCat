<?php

/**
 * Opções de segurança do site (ver também SecurityHeaders,
 * ForcarHttps e ProtecaoFormulariosPublicos em app/Http/Middleware).
 */
return [

    /*
     * Redirecionar http:// para https:// e gerar todos os links em https.
     * Ligado por omissão em produção. Em desenvolvimento (php artisan serve)
     * não há certificado, por isso fica desligado.
     */
    'forcar_https' => (bool) env('FORCAR_HTTPS', env('APP_ENV') === 'production'),

    /*
     * HSTS: depois da primeira visita em https, o browser recusa voltar a
     * usar http neste domínio durante este tempo (1 ano).
     */
    'hsts_segundos' => 31536000,

    /*
     * Administradores e moderadores têm de ativar a autenticação de dois
     * fatores (2FA) antes de usar as áreas de gestão. Por omissão só em
     * produção (para não bloquear quem está a testar o projeto); muda com
     * EXIGIR_2FA_PAPEIS=true/false no .env.
     */
    'exigir_2fa_papeis' => (bool) env('EXIGIR_2FA_PAPEIS', env('APP_ENV') === 'production'),

    /*
     * Proteção contra bots no registo: uma pessoa demora sempre alguns
     * segundos a preencher o formulário; um bot submete de imediato.
     */
    'registo_segundos_minimos' => 3,

    /* Formulários abertos há mais tempo do que isto têm de ser recarregados. */
    'registo_horas_maximas' => 12,

    /*
     * No registo, além do formato, confirma que o domínio do email existe e
     * recebe correio (registo MX no DNS): "nome@gmial.con" é recusado.
     * Desligado nos testes automáticos, que não devem depender da internet.
     */
    'email_dns' => (bool) env('VALIDAR_EMAIL_DNS', env('APP_ENV') !== 'testing'),

    /*
     * Content-Security-Policy: o browser só executa scripts do próprio site
     * (e os inline com o "nonce" desta resposta). Um XSS que consiga meter
     * um <script> na página deixa de correr. Ver SecurityHeaders.
     */
    'csp' => (bool) env('SEGURANCA_CSP', true),

    /* Validade do link enviado por email para confirmar uma nova password. */
    'confirmar_password_minutos' => 60,
];
