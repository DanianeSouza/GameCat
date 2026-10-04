<?php

namespace App\Support;

/**
 * Avatares predefinidos (pixel art em public/images/avatares, gerados por
 * resources/avatares/gerar_avatares.py) para quem não quer usar uma foto.
 *
 * Na coluna users.avatar fica:
 *   - "avatars/abc.jpg"    → foto carregada (no disco "public")
 *   - "predefinido:gato"  → um destes avatares (não há ficheiro para apagar)
 */
class Avatares
{
    public const PREFIXO = 'predefinido:';

    /** id => [nome, grupo], pela ordem em que aparecem no perfil. */
    public const LISTA = [
        'gato' => ['Gato', 'Animais'],
        'cao' => ['Cão', 'Animais'],
        'coelho' => ['Coelho', 'Animais'],
        'raposa' => ['Raposa', 'Animais'],
        'panda' => ['Panda', 'Animais'],
        'coruja' => ['Coruja', 'Animais'],
        'hamster' => ['Hamster', 'Animais'],
        'pinguim' => ['Pinguim', 'Animais'],
        'sapo' => ['Sapo', 'Animais'],
        'robo' => ['Robô', 'Gaming'],
        'alien' => ['Alien', 'Gaming'],
        'fantasma' => ['Fantasma', 'Gaming'],
        'slime' => ['Slime', 'Gaming'],
        'dragao' => ['Dragão', 'Gaming'],
        'astronauta' => ['Astronauta', 'Gaming'],
        'cavaleiro' => ['Cavaleiro', 'Gaming'],
        'ninja' => ['Ninja', 'Gaming'],
        'caveira' => ['Caveira', 'Gaming'],
    ];

    public static function existe(string $id): bool
    {
        return array_key_exists($id, self::LISTA);
    }

    public static function valor(string $id): string
    {
        return self::PREFIXO . $id;
    }

    /** Id do avatar predefinido guardado, ou null se for uma foto (ou nada). */
    public static function idPredefinido(?string $valor): ?string
    {
        if (! $valor || ! str_starts_with($valor, self::PREFIXO)) {
            return null;
        }
        $id = substr($valor, strlen(self::PREFIXO));

        return self::existe($id) ? $id : null;
    }

    /** Endereço da imagem a mostrar (foto ou avatar predefinido). */
    public static function url(?string $valor): ?string
    {
        if (! $valor) {
            return null;
        }
        $id = self::idPredefinido($valor);
        if ($id) {
            return asset("images/avatares/{$id}.svg");
        }

        return str_starts_with($valor, self::PREFIXO) ? null : asset('storage/' . $valor);
    }

    /** Caminho do ficheiro carregado (para apagar), ou null se for predefinido. */
    public static function ficheiro(?string $valor): ?string
    {
        return $valor && ! str_starts_with($valor, self::PREFIXO) ? $valor : null;
    }

    /** @return array<string, array<string, string>> grupo => [id => nome] */
    public static function porGrupo(): array
    {
        $grupos = [];
        foreach (self::LISTA as $id => [$nome, $grupo]) {
            $grupos[$grupo][$id] = $nome;
        }

        return $grupos;
    }
}
