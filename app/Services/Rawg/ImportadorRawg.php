<?php

namespace App\Services\Rawg;

use App\Services\EstudioService;
use App\Services\ManutencaoService;
use App\Support\Imagens;
use App\Support\Plataformas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Importa jogos reais da RAWG, de todas as secções (Android, iOS, PC,
 * PlayStation, Xbox, Nintendo), para as tabelas estudios, jogos,
 * imagens_jogo, plataformas, editoras e lojas (e as de ligação).
 * Chamado por "php artisan jogos:importar".
 *
 * Pode ser corrido várias vezes: estúdios, jogos, plataformas, editoras e
 * lojas guardam o seu rawg_id, por isso uma segunda importação atualiza
 * em vez de duplicar.
 * As imagens (capa + screenshots) são descarregadas para o disco, para o
 * site não depender da RAWG a cada visita.
 */
class ImportadorRawg
{
    /** Screenshots guardadas por jogo (além da capa). */
    private const SCREENSHOTS_POR_JOGO = 4;

    /**
     * Etiquetas da RAWG que interessam às secções da página inicial
     * (as outras, como "atmospheric" ou "steam-achievements", não se guardam).
     */
    public const TAGS_UTEIS = [
        'multiplayer', 'online-multiplayer', 'local-multiplayer', 'pvp', 'online-pvp', 'mmo',
        'co-op', 'online-co-op', 'local-co-op', 'split-screen', 'cooperative',
        'free-to-play', 'singleplayer',
    ];

    /** Listas extra para as secções da página inicial (parâmetros da RAWG). {ano} = ano atual. */
    public const LISTAS_DESTAQUE = [
        'Melhores do ano' => ['dates' => '{ano}-01-01,{ano}-12-31', 'ordering' => '-added'],
        'Free to play' => ['tags' => 'free-to-play'],
        'Multiplayer' => ['tags' => 'multiplayer'],
        'Jogar com amigos' => ['tags' => 'co-op'],
        'Aclamados pela crítica' => ['metacritic' => '90,100', 'ordering' => '-metacritic'],
    ];

    /** Trailers guardados por jogo (só os endereços; os vídeos ficam na RAWG). */
    private const TRAILERS_POR_JOGO = 3;

    /** Limite da coluna descricao (o mesmo da validação do formulário). */
    private const MAX_DESCRICAO = 2000;

    /**
     * Classificação ESRB (EUA, a única que a RAWG tem) convertida para o
     * PEGI (Europa) equivalente mais próximo. É uma aproximação: cada
     * jogo é avaliado separadamente por cada entidade.
     */
    private const ESRB_PARA_PEGI = [
        'everyone' => '3',
        'everyone-10-plus' => '7',
        'teen' => '12',
        'mature' => '18',
        'adults-only' => '18',
    ];

    /** Géneros da RAWG (inglês) em português; os restantes ficam como vêm. */
    private const GENEROS = [
        'action' => 'Ação', 'adventure' => 'Aventura', 'role-playing-games-rpg' => 'RPG',
        'shooter' => 'Tiro', 'racing' => 'Corrida', 'sports' => 'Desporto',
        'strategy' => 'Estratégia', 'puzzle' => 'Puzzle', 'platformer' => 'Plataformas',
        'fighting' => 'Luta', 'simulation' => 'Simulação', 'indie' => 'Indie',
        'arcade' => 'Arcade', 'casual' => 'Casual', 'family' => 'Família',
        'massively-multiplayer' => 'MMO', 'card' => 'Cartas', 'board-games' => 'Tabuleiro',
        'educational' => 'Educativo',
    ];

    /**
     * A RAWG não tem a localização dos estúdios. Para os estúdios mais
     * conhecidos, a cidade vem desta lista.
     */
    private const LOCALIZACOES = [
        'Naughty Dog' => 'Santa Monica, EUA',
        'Santa Monica Studio' => 'Los Angeles, EUA',
        'Insomniac Games' => 'Burbank, EUA',
        'Guerrilla Games' => 'Amesterdão, Países Baixos',
        'Sucker Punch Productions' => 'Bellevue, EUA',
        'Nintendo' => 'Quioto, Japão',
        'Nintendo EPD' => 'Quioto, Japão',
        'Game Freak' => 'Tóquio, Japão',
        'Retro Studios' => 'Austin, EUA',
        'Monolith Soft' => 'Tóquio, Japão',
        'Supercell' => 'Helsínquia, Finlândia',
        'miHoYo' => 'Xangai, China',
        'HoYoverse' => 'Xangai, China',
        'Innersloth' => 'Redmond, EUA',
        'Riot Games' => 'Los Angeles, EUA',
        'Blizzard Entertainment' => 'Irvine, EUA',
        'Square Enix' => 'Tóquio, Japão',
        'Bandai Namco Entertainment' => 'Tóquio, Japão',
        'Sega' => 'Tóquio, Japão',
        'Larian Studios' => 'Gante, Bélgica',
        'Mojang Studios' => 'Estocolmo, Suécia',
        '343 Industries' => 'Redmond, EUA',
        'Turn 10 Studios' => 'Redmond, EUA',
        'Mojang' => 'Estocolmo, Suécia',
        'Rare' => 'Twycross, Reino Unido',
        'Rare Ltd.' => 'Twycross, Reino Unido',
        'Bethesda Game Studios' => 'Rockville, EUA',
        'id Software' => 'Richardson, EUA',
        'Ninja Theory' => 'Cambridge, Reino Unido',
        'The Coalition' => 'Vancouver, Canadá',
        'Playground Games' => 'Leamington Spa, Reino Unido',
        'Obsidian Entertainment' => 'Irvine, EUA',
        'Rockstar North' => 'Edimburgo, Reino Unido',
        'Rockstar Games' => 'Nova Iorque, EUA',
        'CD PROJEKT RED' => 'Varsóvia, Polónia',
        'Ubisoft Montreal' => 'Montreal, Canadá',
        'Valve Software' => 'Bellevue, EUA',
        'Bungie' => 'Bellevue, EUA',
        'Infinity Ward' => 'Woodland Hills, EUA',
        'Treyarch' => 'Santa Monica, EUA',
        'FromSoftware' => 'Tóquio, Japão',
        'Capcom' => 'Osaka, Japão',
        'Remedy Entertainment' => 'Espoo, Finlândia',
        'Arkane Studios' => 'Lyon, França',
        'MachineGames' => 'Uppsala, Suécia',
        'Compulsion Games' => 'Montreal, Canadá',
        'Undead Labs' => 'Seattle, EUA',
        'Double Fine Productions' => 'São Francisco, EUA',
        'inXile Entertainment' => 'Tustin, EUA',
        'Moon Studios' => 'Viena, Áustria',
        'Epic Games' => 'Cary, EUA',
    ];

    /**
     * Estúdios que fazem sobretudo "portes" (adaptam o jogo de outro estúdio
     * para Mac, Linux, Switch, telemóvel...). A RAWG lista os developers por
     * ordem alfabética, por isso o "Batman: Arkham City" aparecia como sendo
     * da Feral Interactive (que só fez a versão de Mac) e não da Rocksteady.
     * Estes só ficam como estúdio do jogo se não houver mais nenhum.
     */
    public const ESTUDIOS_DE_PORTES = [
        'feral interactive', 'aspyr', 'aspyr media', 'virtuos', 'virtuos games', 'panic button', 'iron galaxy',
        'iron galaxy studios', 'qloc', 'nixxes', 'nixxes software', 'disruptive games', 'blind squirrel',
        'blind squirrel games', 'abstraction games', 'grove street games', 'war drum studios', 'engine software',
        'double eleven', 'tantalus', 'tantalus media', 'sickhead games', 'shiny shoe', 'lab42', 'climax studios',
        'general arcade', 'mass media', 'mass media inc', 'd3t', 'd3t ltd', 'secret level', 'saber porting',
        'bluepoint games porting', 'ported', 'nvidia lightspeed studios', 'robot entertainment porting',
    ];

    /** @var array<string, int> contagens para o resumo final */
    private array $resumo = ['jogos' => 0, 'estudios' => 0, 'editoras' => 0, 'imagens' => 0, 'videos' => 0, 'ignorados' => 0];

    public function __construct(
        private RawgCliente $rawg,
        private EstudioService $estudios,
        private ManutencaoService $manutencao,
    ) {
    }

    /**
     * Apaga todos os estúdios (e, em cascata, jogos, reviews, favoritos e
     * galerias), incluindo os ficheiros de imagem. Usa o EstudioService
     * para não repetir a lógica de limpeza dos ficheiros.
     *
     * @return int número de estúdios apagados
     */
    public function apagarCatalogoAtual(): int
    {
        $ids = DB::table('estudios')->pluck('id');

        foreach ($ids as $id) {
            $this->estudios->apagar($id);
        }

        // Editoras e lojas só existem por causa dos jogos importados
        DB::table('editoras')->delete();
        DB::table('lojas')->delete();

        return $ids->count();
    }

    /**
     * Lista de jogos a importar: os $porFamilia mais populares de cada
     * família (Android, iOS, PC, PlayStation, Xbox, Nintendo), sem repetir
     * os que aparecem em mais do que uma (ex.: GTA V está em PC e consolas).
     *
     * @param  array<int, string>|null  $familias  só estas famílias (null = todas)
     * @return array<int, array<string, mixed>> itens da lista da RAWG
     */
    public function listar(int $porFamilia, ?array $familias = null): array
    {
        $jogos = [];

        foreach (Plataformas::FAMILIAS as $familia => $dados) {
            if (! $dados['rawg'] || ($familias && ! in_array($familia, $familias, true))) {
                continue;
            }

            foreach ($this->rawg->jogos($porFamilia, $dados['rawg']) as $jogo) {
                $jogos[$jogo['id']] ??= $jogo; // a chave pelo id da RAWG tira os repetidos
            }
        }

        return array_values($jogos);
    }

    /**
     * Junta à lista as listas de destaque (ano atual, free to play,
     * multiplayer, co-op, aclamados), $porLista jogos de cada, sem repetidos.
     *
     * @param  array<int, array<string, mixed>>  $lista
     * @return array<int, array<string, mixed>>
     */
    public function juntarDestaques(array $lista, int $porLista): array
    {
        $porId = [];
        foreach ($lista as $jogo) {
            $porId[$jogo['id']] = $jogo;
        }

        foreach (self::LISTAS_DESTAQUE as $filtros) {
            $filtros = array_map(fn ($v) => str_replace('{ano}', (string) now()->year, $v), $filtros);
            foreach ($this->rawg->jogos($porLista, null, $filtros) as $jogo) {
                $porId[$jogo['id']] ??= $jogo;
            }
        }

        return array_values($porId);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lista  resultado de listar()
     * @param  callable(string): void|null  $progresso  recebe o nome de cada jogo (para a barra do comando)
     * @return array<string, int> resumo: jogos, estudios, editoras, imagens, ignorados
     */
    public function importar(array $lista, ?callable $progresso = null): array
    {
        foreach ($lista as $jogo) {
            $progresso && $progresso($jogo['name'] ?? '?');

            // Sem data de lançamento (jogos anunciados) não cabe no catálogo:
            // a data é obrigatória na tabela jogos
            if (empty($jogo['released'])) {
                $this->resumo['ignorados']++;
                continue;
            }

            $detalhe = $this->rawg->detalheJogo($jogo['id']);
            $estudioId = $this->guardarEstudio(self::escolherDeveloper($detalhe['developers'] ?? []));

            $jogoId = $this->guardarJogo($jogo, $detalhe, $estudioId);

            // As plataformas vêm do detalhe do jogo (a ficha completa da RAWG),
            // não da lista, que pode vir resumida
            $this->ligarPlataformas($jogoId, $detalhe['platforms'] ?? $jogo['platforms'] ?? []);
            $this->ligar('jogo_editora', 'editora_id', $jogoId, array_map(
                fn ($editora) => $this->guardarEditora($editora), $detalhe['publishers'] ?? []
            ));
            $this->ligar('jogo_loja', 'loja_id', $jogoId, array_filter(array_map(
                fn ($item) => $this->guardarLoja($item['store'] ?? []), $jogo['stores'] ?? []
            )));

            $this->guardarTags($jogoId, $jogo['tags'] ?? $detalhe['tags'] ?? []);
            $this->atualizarExtras($jogoId, (int) $jogo['id']);
        }

        $this->manutencao->marcarPremios();

        return $this->resumo;
    }

    /**
     * O estúdio principal do jogo: o primeiro developer que não seja um
     * estúdio de portes (ver ESTUDIOS_DE_PORTES); se só houver estúdios de
     * portes, o primeiro.
     *
     * @param  array<int, array<string, mixed>>  $developers
     * @return array<string, mixed>|null
     */
    public static function escolherDeveloper(array $developers): ?array
    {
        foreach ($developers as $developer) {
            $nome = Str::lower(trim((string) ($developer['name'] ?? '')));
            if ($nome !== '' && ! in_array($nome, self::ESTUDIOS_DE_PORTES, true)) {
                return $developer;
            }
        }

        return $developers[0] ?? null;
    }

    /**
     * Volta a ler um jogo já importado da RAWG e corrige o estúdio, as
     * plataformas e as editoras (e, com $imagens, a capa e a galeria).
     * Usado pelo comando catalogo:reparar.
     *
     * @return array<int, string> o que mudou (para o relatório)
     */
    public function sincronizarJogo(int $jogoId, int $rawgId, bool $imagens = false): array
    {
        $detalhe = $this->rawg->detalheJogo($rawgId);
        $jogo = DB::table('jogos')->where('id', $jogoId)->first();
        $mudancas = [];

        $estudioId = $this->guardarEstudio(self::escolherDeveloper($detalhe['developers'] ?? []));
        if ((int) $jogo->estudio_id !== $estudioId) {
            $mudancas[] = 'estúdio: ' . DB::table('estudios')->where('id', $jogo->estudio_id)->value('nome') . ' → ' . DB::table('estudios')->where('id', $estudioId)->value('nome');
        }

        $antes = DB::table('jogo_plataforma')->where('jogo_id', $jogoId)->pluck('plataforma_id')->sort()->values()->all();
        $this->ligarPlataformas($jogoId, $detalhe['platforms'] ?? []);
        $depois = DB::table('jogo_plataforma')->where('jogo_id', $jogoId)->pluck('plataforma_id')->sort()->values()->all();
        if ($antes !== $depois) {
            $mudancas[] = 'plataformas: ' . DB::table('plataformas')->whereIn('id', $depois)->orderBy('nome')->pluck('nome')->implode(', ');
        }

        $this->ligar('jogo_editora', 'editora_id', $jogoId, array_map(
            fn ($editora) => $this->guardarEditora($editora), $detalhe['publishers'] ?? []
        ));

        $dados = ['estudio_id' => $estudioId, 'rawg_id' => $rawgId, 'updated_at' => now()];

        if ($imagens) {
            $capa = $this->guardarImagem($detalhe['background_image'] ?? null, 'jogos');
            if ($capa) {
                $antigas = array_filter([$jogo->capa, $jogo->capa ? Imagens::caminhoMiniatura($jogo->capa) : null]);
                $dados['capa'] = $capa;
                $dados['cor'] = Imagens::corDominante($capa);
                Storage::delete($antigas);
                $mudancas[] = 'capa nova';
            }

            $screenshots = array_slice($this->rawg->screenshots($rawgId), 1, self::SCREENSHOTS_POR_JOGO);
            if ($screenshots) {
                $antigas = DB::table('imagens_jogo')->where('jogo_id', $jogoId)->pluck('caminho')->all();
                DB::table('imagens_jogo')->where('jogo_id', $jogoId)->delete();
                Storage::delete([...$antigas, ...array_map(fn ($c) => Imagens::caminhoMiniatura($c), $antigas)]);
                foreach ($screenshots as $screenshot) {
                    if ($caminho = $this->guardarImagem($screenshot['image'] ?? null, 'jogos/galeria')) {
                        DB::table('imagens_jogo')->insert(['jogo_id' => $jogoId, 'caminho' => $caminho, 'created_at' => now(), 'updated_at' => now()]);
                    }
                }
                $mudancas[] = 'galeria nova (' . count($screenshots) . ')';
            }
        }

        DB::table('jogos')->where('id', $jogoId)->update($dados);

        return $mudancas;
    }

    /**
     * O que sincronizarJogo() mudaria, sem mudar nada: faz a sincronização
     * dentro de uma transação e desfaz tudo no fim (imagens não são tocadas).
     *
     * @return array<int, string> diferenças entre o catálogo e a RAWG
     */
    public function compararJogo(int $jogoId, int $rawgId): array
    {
        DB::beginTransaction();
        try {
            return $this->sincronizarJogo($jogoId, $rawgId);
        } finally {
            DB::rollBack();
        }
    }

    /** @param  array<int, array<string, mixed>>  $plataformas  itens {platform: {id, name, slug}} */
    private function ligarPlataformas(int $jogoId, array $plataformas): void
    {
        if (! $plataformas) {
            return; // resposta sem plataformas: mantém as que o jogo já tem
        }
        $this->ligar('jogo_plataforma', 'plataforma_id', $jogoId, array_filter(array_map(
            fn ($item) => $this->guardarPlataforma($item['platform'] ?? []), $plataformas
        )));
    }

    /**
     * Links das lojas e trailers de um jogo já importado. Também é usado
     * pelo comando jogos:extras, para completar jogos importados antes.
     * Uma falha aqui (ex.: a RAWG não responde) não interrompe a importação.
     *
     * @return array{lojas: int, videos: int}
     */
    public function atualizarExtras(int $jogoId, int $rawgId): array
    {
        $contagem = ['lojas' => 0, 'videos' => 0];

        try {
            foreach ($this->rawg->lojasJogo($rawgId) as $item) {
                $url = self::urlSegura($item['url'] ?? null, aceitarHttp: true);
                $lojaId = DB::table('lojas')->where('rawg_id', $item['store_id'] ?? 0)->value('id');
                if (! $lojaId || ! $url) {
                    continue;
                }
                DB::table('jogo_loja')->updateOrInsert(
                    ['jogo_id' => $jogoId, 'loja_id' => $lojaId],
                    ['url' => $url]
                );
                $contagem['lojas']++;
            }

            $videos = array_slice($this->rawg->trailers($rawgId), 0, self::TRAILERS_POR_JOGO);
            DB::table('jogo_videos')->where('jogo_id', $jogoId)->delete();
            foreach ($videos as $video) {
                // Vídeos e imagens vão para <video src> e <img src>: só https
                $url480 = self::urlSegura($video['data']['480'] ?? null);
                $urlMax = self::urlSegura($video['data']['max'] ?? null);
                if (! $url480 && ! $urlMax) {
                    continue;
                }
                DB::table('jogo_videos')->insert([
                    'jogo_id' => $jogoId,
                    'rawg_id' => $video['id'] ?? null,
                    'nome' => Str::limit($video['name'] ?? 'Trailer', 150, ''),
                    'imagem' => self::urlSegura($video['preview'] ?? null),
                    'url_480' => $url480,
                    'url_max' => $urlMax,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $contagem['videos']++;
            }
        } catch (\Throwable $erro) {
            report(new \RuntimeException(RawgCliente::semChave($erro->getMessage()))); // sem a chave no log
        }

        $this->resumo['videos'] = ($this->resumo['videos'] ?? 0) + $contagem['videos'];

        return $contagem;
    }

    /**
     * Cria (ou reaproveita) o estúdio. Jogos sem developer na RAWG ficam
     * num estúdio "Desconhecido", para não se perderem.
     *
     * @param  array<string, mixed>|null  $developer
     */
    private function guardarEstudio(?array $developer): int
    {
        $rawgId = $developer['id'] ?? 0;
        $nome = $developer['name'] ?? 'Estúdio desconhecido';

        $existente = DB::table('estudios')->where('rawg_id', $rawgId)->value('id');
        if ($existente) {
            return $existente;
        }

        // Um estúdio com o mesmo nome criado à mão (ou do catálogo antigo) é o
        // mesmo estúdio: passa a ter o rawg_id em vez de se criar um duplicado
        if ($rawgId) {
            $mesmoNome = DB::table('estudios')->whereNull('rawg_id')->whereRaw('lower(nome) = ?', [Str::lower($nome)])->value('id');
            if ($mesmoNome) {
                DB::table('estudios')->where('id', $mesmoNome)->update(['rawg_id' => $rawgId, 'updated_at' => now()]);

                return $mesmoNome;
            }
        }

        $this->resumo['estudios']++;

        return DB::table('estudios')->insertGetId([
            'rawg_id' => $rawgId,
            'nome' => Str::limit($nome, 100, ''),
            'localizacao' => self::LOCALIZACOES[$nome] ?? null,
            'logo' => null, // a RAWG não tem logótipos de estúdios
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $jogo  item da lista
     * @param  array<string, mixed>  $detalhe  resposta de games/{id}
     */
    private function guardarJogo(array $jogo, array $detalhe, int $estudioId): int
    {
        $existente = DB::table('jogos')->where('rawg_id', $jogo['id'])->first();

        $dados = [
            'nome' => Str::limit($jogo['name'], 150, ''),
            'descricao' => $this->descricao($detalhe['description_raw'] ?? null),
            'data_lancamento' => Carbon::parse($jogo['released'])->toDateString(),
            'genero' => $this->genero($jogo['genres'] ?? []),
            'pegi' => self::ESRB_PARA_PEGI[$jogo['esrb_rating']['slug'] ?? ''] ?? null,
            'estudio_id' => $estudioId,
            ...$this->dadosDestaque($jogo, $detalhe),
            'updated_at' => now(),
        ];

        if ($existente) {
            // Jogos importados antes de haver cor de destaque: calcula agora
            if (! $existente->cor && $existente->capa) {
                $dados['cor'] = Imagens::corDominante($existente->capa);
            }
            DB::table('jogos')->where('id', $existente->id)->update($dados);

            return $existente->id; // imagens já foram descarregadas na primeira importação
        }

        $dados['capa'] = $this->guardarImagem($jogo['background_image'] ?? null, 'jogos');
        $dados['cor'] = Imagens::corDominante($dados['capa']);
        $jogoId = DB::table('jogos')->insertGetId($dados + ['rawg_id' => $jogo['id'], 'created_at' => now()]);
        $this->resumo['jogos']++;

        // A primeira "short screenshot" é a própria capa: salta-se
        $screenshots = array_slice($jogo['short_screenshots'] ?? [], 1, self::SCREENSHOTS_POR_JOGO);
        foreach ($screenshots as $screenshot) {
            $caminho = $this->guardarImagem($screenshot['image'] ?? null, 'jogos/galeria');
            if ($caminho) {
                DB::table('imagens_jogo')->insert([
                    'jogo_id' => $jogoId, 'caminho' => $caminho, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        return $jogoId;
    }

    /**
     * Notas, popularidade e tamanho (para as secções da página inicial).
     *
     * @param  array<string, mixed>  $jogo  item da lista
     * @param  array<string, mixed>  $detalhe  resposta de games/{id}
     * @return array<string, mixed>
     */
    public function dadosDestaque(array $jogo, array $detalhe): array
    {
        $dados = [
            'metacritic' => $jogo['metacritic'] ?? $detalhe['metacritic'] ?? null,
            'rating_rawg' => isset($jogo['rating']) ? round((float) $jogo['rating'], 2) : ($detalhe['rating'] ?? null),
            'avaliacoes_rawg' => $jogo['ratings_count'] ?? $detalhe['ratings_count'] ?? null,
            'popularidade' => $jogo['added'] ?? $detalhe['added'] ?? null,
        ];

        $tamanho = self::tamanhoGb($detalhe['platforms'] ?? $jogo['platforms'] ?? []);
        if ($tamanho !== null) {
            $dados['tamanho_gb'] = $tamanho;
        }

        return $dados;
    }

    /**
     * Espaço em disco mínimo (GB), lido dos requisitos de PC da RAWG
     * ("Storage: 50 GB available space", "Hard Drive: 512 MB"...).
     *
     * @param  array<int, array<string, mixed>>  $plataformas
     */
    public static function tamanhoGb(array $plataformas): ?float
    {
        foreach ($plataformas as $item) {
            $requisitos = $item['requirements']['minimum'] ?? $item['requirements_en']['minimum'] ?? null;
            if (! is_string($requisitos)) {
                continue;
            }
            if (preg_match('/(?:storage|hard\s*(?:disk|drive)(?:\s*space)?|disk\s*space|hdd)\s*:?\s*([\d.,]+)\s*(gb|mb)/i', $requisitos, $m)) {
                $valor = (float) str_replace(',', '.', $m[1]);
                $gb = strtolower($m[2]) === 'mb' ? $valor / 1024 : $valor;
                if ($gb > 0 && $gb < 1000) {
                    return round($gb, 1);
                }
            }
        }

        return null;
    }

    /** Notas, popularidade, tamanho e etiquetas de um jogo já importado (1 pedido à RAWG). */
    public function atualizarDestaque(int $jogoId, int $rawgId): void
    {
        try {
            $detalhe = $this->rawg->detalheJogo($rawgId);
            DB::table('jogos')->where('id', $jogoId)->update($this->dadosDestaque([], $detalhe) + ['updated_at' => now()]);
            $this->guardarTags($jogoId, $detalhe['tags'] ?? []);
        } catch (\Throwable $erro) {
            report(new \RuntimeException(RawgCliente::semChave($erro->getMessage()))); // sem a chave no log
        }
    }

    /** @param  array<int, array<string, mixed>>  $tags */
    public function guardarTags(int $jogoId, array $tags): void
    {
        $uteis = array_values(array_unique(array_filter(
            array_map(fn ($tag) => $tag['slug'] ?? null, $tags),
            fn ($slug) => in_array($slug, self::TAGS_UTEIS, true)
        )));

        DB::table('jogo_tag')->where('jogo_id', $jogoId)->delete();
        if ($uteis) {
            DB::table('jogo_tag')->insert(array_map(fn ($tag) => ['jogo_id' => $jogoId, 'tag' => $tag], $uteis));
        }
    }

    /**
     * Plataforma pelo id da RAWG; se ainda não existir, procura pelo slug
     * (as plataformas base, criadas na instalação, ainda não têm rawg_id)
     * e só depois cria uma nova, com a família deduzida do slug.
     *
     * @param  array<string, mixed>  $plataforma  {id, name, slug}
     */
    private function guardarPlataforma(array $plataforma): ?int
    {
        if (empty($plataforma['id']) || empty($plataforma['slug'])) {
            return null;
        }

        $id = DB::table('plataformas')->where('rawg_id', $plataforma['id'])->value('id');
        if ($id) {
            return $id;
        }

        $id = DB::table('plataformas')->where('slug', $plataforma['slug'])->value('id');
        if ($id) {
            DB::table('plataformas')->where('id', $id)->update(['rawg_id' => $plataforma['id'], 'updated_at' => now()]);

            return $id;
        }

        return DB::table('plataformas')->insertGetId([
            'rawg_id' => $plataforma['id'],
            'nome' => Str::limit($plataforma['name'] ?? $plataforma['slug'], 60, ''),
            'slug' => Str::limit($plataforma['slug'], 60, ''),
            'familia' => Plataformas::familiaDe($plataforma['slug']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $editora  {id, name} */
    private function guardarEditora(array $editora): int
    {
        $id = DB::table('editoras')->where('rawg_id', $editora['id'])->value('id');
        if ($id) {
            return $id;
        }

        $this->resumo['editoras']++;

        return DB::table('editoras')->insertGetId([
            'rawg_id' => $editora['id'],
            'nome' => Str::limit($editora['name'], 100, ''),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $loja  {id, name, slug, domain} */
    private function guardarLoja(array $loja): ?int
    {
        if (empty($loja['id']) || empty($loja['slug'])) {
            return null;
        }

        $id = DB::table('lojas')->where('rawg_id', $loja['id'])->orWhere('slug', $loja['slug'])->value('id');
        if ($id) {
            return $id;
        }

        return DB::table('lojas')->insertGetId([
            'rawg_id' => $loja['id'],
            'nome' => Str::limit($loja['name'] ?? $loja['slug'], 60, ''),
            'slug' => Str::limit($loja['slug'], 60, ''),
            'dominio' => isset($loja['domain']) ? Str::limit($loja['domain'], 100, '') : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Substitui as ligações do jogo numa tabela de ligação (ex.: as
     * plataformas), para uma segunda importação refletir a RAWG atual.
     *
     * @param  array<int, int>  $ids
     */
    private function ligar(string $tabela, string $coluna, int $jogoId, array $ids): void
    {
        DB::table($tabela)->where('jogo_id', $jogoId)->delete();

        $linhas = array_map(fn ($id) => ['jogo_id' => $jogoId, $coluna => $id], array_values(array_unique($ids)));
        if ($linhas) {
            DB::table($tabela)->insert($linhas);
        }
    }

    /**
     * Um URL vindo da API só é guardado se for mesmo um endereço web
     * (https, ou http nos links das lojas) e couber na coluna: um
     * "javascript:..." num href ou um esquema estranho num <video> ficam de
     * fora.
     */
    public static function urlSegura(?string $url, bool $aceitarHttp = false): ?string
    {
        if (! $url || strlen($url) > 500 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $esquema = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $esquema === 'https' || ($aceitarHttp && $esquema === 'http') ? $url : null;
    }

    /** Descarrega a imagem para o disco; devolve o caminho ou null se falhar. */
    private function guardarImagem(?string $url, string $pasta): ?string
    {
        if (! $url) {
            return null;
        }

        $conteudo = $this->rawg->descarregarImagem($url);
        if (! $conteudo) {
            return null;
        }

        // A extensão vem do conteúdo real (e não do URL): só imagens
        $info = @getimagesizefromstring($conteudo);
        $extensao = match ($info['mime'] ?? null) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => null,
        };
        if (! $extensao) {
            return null;
        }
        $caminho = $pasta . '/' . Str::random(40) . '.' . $extensao;
        Storage::put($caminho, $conteudo);
        Imagens::otimizar($caminho); // as originais chegam a ter 10 MB
        Imagens::criarMiniatura($caminho); // versão leve para os cartões
        $this->resumo['imagens']++;

        return $caminho;
    }

    /**
     * Descrição em texto simples, cortada ao limite do formulário.
     * Muitas descrições da RAWG trazem a seguir uma tradução em espanhol
     * ("Español" numa linha sozinha): essa parte é retirada.
     */
    private function descricao(?string $texto): ?string
    {
        $texto = preg_split('/\R\s*Español\s*\R/u', (string) $texto)[0];
        $texto = trim($texto);

        return $texto === '' ? null : Str::limit($texto, self::MAX_DESCRICAO - 3);
    }

    /** @param  array<int, array<string, mixed>>  $generos */
    private function genero(array $generos): ?string
    {
        $primeiro = $generos[0] ?? null;
        if (! $primeiro) {
            return null;
        }

        return self::GENEROS[$primeiro['slug'] ?? ''] ?? Str::limit($primeiro['name'], 100, '');
    }
}
