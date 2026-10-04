<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prémios conhecidos: a categoria "Jogo do Ano" dos The Game Awards
 * (vencedor e indicados de cada edição). A RAWG não tem dados de prémios,
 * por isso a lista está aqui e é aplicada aos jogos do catálogo pelo nome
 * e pelo ano de lançamento (para não confundir "God of War" de 2018 com o
 * de 2005). O admin também pode escrever o prémio no formulário do jogo.
 */
class Premios
{
    /** ano da cerimónia => [vencedor, ...indicados] */
    public const JOGO_DO_ANO = [
        2014 => ['Dragon Age: Inquisition', 'Bayonetta 2', 'Dark Souls II', 'Hearthstone', 'Middle-earth: Shadow of Mordor'],
        2015 => ['The Witcher 3: Wild Hunt', 'Bloodborne', 'Fallout 4', 'Metal Gear Solid V: The Phantom Pain', 'Super Mario Maker'],
        2016 => ['Overwatch', 'DOOM', 'Inside', 'Titanfall 2', 'Uncharted 4: A Thief\'s End'],
        2017 => ['The Legend of Zelda: Breath of the Wild', 'Horizon Zero Dawn', 'Persona 5', 'PlayerUnknown\'s Battlegrounds', 'Super Mario Odyssey'],
        2018 => ['God of War', 'Assassin\'s Creed Odyssey', 'Celeste', 'Marvel\'s Spider-Man', 'Monster Hunter: World', 'Red Dead Redemption 2'],
        2019 => ['Sekiro: Shadows Die Twice', 'Control', 'Death Stranding', 'Mortal Kombat 11', 'Resident Evil 2', 'Super Smash Bros. Ultimate'],
        2020 => ['The Last of Us Part II', 'Animal Crossing: New Horizons', 'DOOM Eternal', 'Final Fantasy VII Remake', 'Ghost of Tsushima', 'Hades'],
        2021 => ['It Takes Two', 'Deathloop', 'Metroid Dread', 'Psychonauts 2', 'Ratchet & Clank: Rift Apart', 'Resident Evil Village'],
        2022 => ['Elden Ring', 'A Plague Tale: Requiem', 'God of War Ragnarök', 'Horizon Forbidden West', 'Stray', 'Xenoblade Chronicles 3'],
        2023 => ['Baldur\'s Gate 3', 'Alan Wake 2', 'Marvel\'s Spider-Man 2', 'Resident Evil 4', 'Super Mario Bros. Wonder', 'The Legend of Zelda: Tears of the Kingdom'],
        2024 => ['Astro Bot', 'Balatro', 'Black Myth: Wukong', 'Elden Ring: Shadow of the Erdtree', 'Final Fantasy VII Rebirth', 'Metaphor: ReFantazio'],
        2025 => ['Clair Obscur: Expedition 33', 'Death Stranding 2: On the Beach', 'Donkey Kong Bananza', 'Hades II', 'Hollow Knight: Silksong', 'Kingdom Come: Deliverance II'],
    ];

    /** Nome simplificado para comparar ("Marvel's Spider-Man" ≈ "marvels spider man"). */
    public static function normalizar(string $nome): string
    {
        $nome = Str::lower(Str::ascii($nome));
        $nome = preg_replace('/\(\d{4}\)/', '', $nome); // "God of War (2018)"
        $nome = preg_replace('/[^a-z0-9]+/', ' ', $nome);

        return trim(preg_replace('/\s+/', ' ', $nome));
    }

    /** Texto do prémio para um jogo, ou null. O ano de lançamento tem de bater certo com a cerimónia. */
    public static function para(string $nome, ?string $dataLancamento): ?string
    {
        $chave = self::normalizar($nome);
        $ano = $dataLancamento ? (int) substr($dataLancamento, 0, 4) : null;

        foreach (self::JOGO_DO_ANO as $cerimonia => $jogos) {
            foreach ($jogos as $i => $candidato) {
                if (self::normalizar($candidato) !== $chave) {
                    continue;
                }
                // Lançado no ano da cerimónia (ou no fim do anterior)
                if ($ano && ($ano < $cerimonia - 1 || $ano > $cerimonia)) {
                    continue;
                }

                return ($i === 0 ? 'Jogo do Ano' : 'Indicado a Jogo do Ano') . " · The Game Awards {$cerimonia}";
            }
        }

        return null;
    }

    /** Aplica a lista a todos os jogos (não apaga prémios escritos pelo admin). @return int jogos marcados */
    public static function aplicar(): int
    {
        $marcados = 0;
        DB::table('jogos')->whereNull('premios')->select('id', 'nome', 'data_lancamento')->orderBy('id')
            ->each(function ($jogo) use (&$marcados) {
                if ($premio = self::para($jogo->nome, $jogo->data_lancamento)) {
                    DB::table('jogos')->where('id', $jogo->id)->update(['premios' => $premio]);
                    $marcados++;
                }
            });

        return $marcados;
    }
}
