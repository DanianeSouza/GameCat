<?php

namespace App\Http\Controllers;

use App\Queries\DashboardQuery;
use App\Queries\EstudiosQuery;
use App\Queries\InicioQuery;
use App\Queries\JogosQuery;
use App\Queries\PlataformasQuery;

/** Página inicial pública, Termos de Utilização e Política de Privacidade. */
class HomeController extends Controller
{
    /** Contagens gerais, montra, secções por plataforma, populares, secções temáticas, top 3 avaliados e estúdios. */
    public function index(JogosQuery $jogos, EstudiosQuery $estudios, DashboardQuery $resumo, PlataformasQuery $plataformas, InicioQuery $inicio)
    {
        return view('home', [
            ...$resumo->totais(),
            'destaques' => $estudios->destaques(12),
            'topJogos' => $jogos->maisBemAvaliados(3),
            'emDestaque' => $jogos->emDestaque(17), // 5 na montra + 12 nos populares
            'familias' => $plataformas->familias(),
            'seccoes' => $inicio->seccoes(), // melhores do ano, Android, amigos, multiplayer, grátis, leves, prémios, público
        ]);
    }

    /** Termos de Utilização (regras do site, conteúdo dos utilizadores, API). */
    public function termos()
    {
        return view('termos');
    }

    /** Política de Privacidade (RGPD): dados, cookies, prazos e direitos. */
    public function privacidade()
    {
        return view('privacidade');
    }

    /**
     * Manifesto da aplicação instalável (PWA). É gerado aqui, e não num
     * ficheiro fixo, para o nome vir sempre de APP_NAME no .env.
     */
    public function manifest()
    {
        return response()->json([
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'description' => 'Catálogo de jogos de mobile, PC e consolas, com reviews da comunidade.',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            // Com a app instalada, o Chrome abria uma janela nova da app a cada
            // link do site clicado no browser ("captura de links"). Assim os
            // links ficam no separador onde se clicou e, se a app já estiver
            // aberta, é essa janela que navega (em vez de abrir outra).
            'handle_links' => 'not-preferred',
            'launch_handler' => ['client_mode' => ['navigate-existing', 'auto']],
            'id' => '/',
            'background_color' => '#070b1d',
            'theme_color' => '#070b1d',
            'lang' => 'pt-PT',
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
